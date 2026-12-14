#!/usr/bin/env bash
# Install root-owned at /usr/local/sbin/yoowii-deploy-preprod.
# Requires exactly one pinned commit SHA and its Compose file on stdin.
# Recreate php/nginx and an existing, explicitly opted-in Messenger worker.
# No migrations, database or volume deletion; never auto-enable a new worker.
set -Eeuo pipefail
umask 077

[[ "${EUID}" -eq 0 ]] || { echo "Must run as root" >&2; exit 1; }
[[ "$#" -eq 1 && "$1" =~ ^[a-f0-9]{40}$ ]] || { echo "Usage: $0 <40-character commit SHA> < compose.preprod.yml" >&2; exit 2; }
tag="sha-$1"
dir=/opt/yoowii/preprod
cd "$dir"
exec 9>/run/lock/yoowii-preprod-deploy.lock
flock -n 9 || { echo "Another preprod deployment is running" >&2; exit 3; }

[[ -f .env && -f compose.preprod.yml ]] || { echo "Missing Compose or .env" >&2; exit 4; }
old_tag="$(sed -n 's/^YOOWII_IMAGE_TAG=//p' .env | tail -1)"
[[ "$old_tag" =~ ^sha-[a-f0-9]{40}$ ]] || { echo "Invalid existing image tag" >&2; exit 5; }

staged="$(mktemp "$dir/.compose.preprod.staged.XXXXXXXX")"
backup="$(mktemp "$dir/.compose.preprod.previous.XXXXXXXX")"
pinned="$(mktemp "$dir/.compose.preprod.pinned.XXXXXXXX")"
env_tmp=""
cleanup() { rm -f "$staged" "$backup" "$pinned"; [[ -z "$env_tmp" ]] || rm -f "$env_tmp"; }
trap cleanup EXIT

# CI sends the committed Compose via SSH stdin; never read untrusted server paths.
cat > "$staged"
[[ -s "$staged" && "$(wc -c < "$staged")" -le 131072 ]] || { echo "Invalid or oversized Compose payload" >&2; exit 6; }
# A SHA argument alone is not proof that stdin belongs to the commit.
# Never run a caller-supplied Compose as root without checking its provenance.
curl --fail --silent --show-error --location --proto '=https' --tlsv1.2 \
  --connect-timeout 8 --max-time 40 \
  --output "$pinned" \
  "https://raw.githubusercontent.com/yoowii/yoowii/$1/compose.preprod.yml"
if ! cmp -s "$staged" "$pinned"; then
  echo "Compose payload differs from the immutable GitHub commit $1" >&2
  exit 8
fi
echo "Pinned Compose verified against GitHub commit $1"
cp -p compose.preprod.yml "$backup"
chown --reference=compose.preprod.yml "$staged"
chmod --reference=compose.preprod.yml "$staged"

# Validate before touching the active Compose, images or app containers.
YOOWII_IMAGE_TAG="$tag" docker compose --env-file "$dir/.env" -f "$staged" config --quiet
for service in php nginx; do
  YOOWII_IMAGE_TAG="$tag" docker compose --env-file "$dir/.env" -f "$staged" config --services | grep -Fxq "$service" || {
    echo "Required service absent: $service" >&2; exit 7;
  }
done

# This pipeline only recreates php/nginx. Reject changes requiring a separate
# infrastructure rollout, including edits to mounts and published ports.
# Compare normalized Compose models using the same image tag and .env.
old_model="$(mktemp "$dir/.compose.preprod.old-json.XXXXXXXX")"
new_model="$(mktemp "$dir/.compose.preprod.new-json.XXXXXXXX")"
cleanup() {
  rm -f "$staged" "$backup" "$pinned" "$old_model" "$new_model"
  [[ -z "$env_tmp" ]] || rm -f "$env_tmp"
}
YOOWII_IMAGE_TAG="$tag" docker compose --env-file "$dir/.env" -f "$dir/compose.preprod.yml" config --format json > "$old_model"
YOOWII_IMAGE_TAG="$tag" docker compose --env-file "$dir/.env" -f "$staged" config --format json > "$new_model"
python3 - "$old_model" "$new_model" "$tag" <<'PY'
import json
import sys

with open(sys.argv[1], encoding="utf-8") as source:
    old = json.load(source)
with open(sys.argv[2], encoding="utf-8") as source:
    new = json.load(source)

expected = {"php", "nginx", "mysql", "redis"}
if set(new.get("services", {})) != expected:
    sys.exit("Unsafe Compose: service list changed; use an approved infrastructure rollout.")

for name in ("mysql", "redis"):
    if old["services"].get(name) != new["services"].get(name):
        sys.exit(f"Unsafe Compose: {name} configuration changed.")

# A single, explicitly pre-provisioned Happy CMS volume may be adopted once.
# Everything else (including mysql_data and historical volumes) remains fixed.
# The same project prefix and exact mount destination are enforced below.
# Permit exactly the one-time adoption of the two existing, pre-labelled
# Docker volumes. The names must stay identical, and mysql_data is protected.
# No other volume changes are allowed through the application deploy workflow.
for name in ("networks", "secrets", "configs"):
    if old.get(name, {}) != new.get(name, {}):
        sys.exit(f"Unsafe Compose: top-level {name} changed.")

old_volumes = old.get("volumes", {})
new_volumes = new.get("volumes", {})
added_keys = set(new_volumes) - set(old_volumes)
removed_keys = set(old_volumes) - set(new_volumes)
cms_adoption = (added_keys == {"happy_cms_media"} and not removed_keys)
if added_keys or removed_keys:
    # Only the single new CMS volume is allowed. No existing volume may
    # disappear or change identity.
    if not cms_adoption:
        print("Unsafe Compose: volume keys changed.", file=sys.stderr)
        print("Only in active VPS Compose: " + (", ".join(sorted(removed_keys)) or "(none)"), file=sys.stderr)
        print("Only in pinned GitHub Compose: " + (", ".join(sorted(added_keys)) or "(none)"), file=sys.stderr)
        sys.exit("Unapproved volume changes; stop before any mutation.")
    cms_definition = new_volumes["happy_cms_media"]
    if cms_definition != {"name": "yoowii-preprod_happy_cms_media"}:
        sys.exit("Unsafe Compose: unexpected Happy CMS volume identity or options.")
    print("Approved one-time CMS volume declaration (pre-existing volume required).")
for name in old_volumes:
    before, after = old_volumes[name], new_volumes[name]
    if before == after:
        continue
    expected_name = f"yoowii-preprod_{name}"
    if (name not in {"media", "private_assets"}
            or before.get("name") != expected_name
            or bool(before.get("external"))
            or after != {"name": expected_name, "external": True}):
        sys.exit(f"Unsafe Compose: volume {name} changed unexpectedly.")
    print(f"Approved external-volume adoption: {expected_name}")

for name in ("php", "nginx"):
    before = old["services"].get(name, {})
    after = new["services"][name]
    expected_image = f"ghcr.io/yoowii/yoowii-{name}:{sys.argv[3]}"
    if after.get("image") != expected_image:
        sys.exit(f"Unsafe Compose: {name} image must be {expected_image}.")
    for field in ("networks", "ports", "expose", "network_mode",
                  "privileged", "devices", "cap_add", "pid", "ipc",
                  "userns_mode", "secrets", "configs"):
        if before.get(field) != after.get(field):
            sys.exit(f"Unsafe Compose: {name}.{field} changed.")
    old_mounts = before.get("volumes", [])
    new_mounts = after.get("volumes", [])
    if not cms_adoption or name != "php":
        if old_mounts != new_mounts:
            sys.exit(f"Unsafe Compose: {name}.volumes changed.")
        continue
    cms_target = "/srv/sylius/var/happy-cms-media"
    cms_mounts = [m for m in new_mounts if m.get("target") == cms_target]
    # Require exactly one writable, named CMS volume, with no exotic bind,
    # propagation, subpath or nocopy behavior.
    if len(cms_mounts) != 1:
        sys.exit("Unsafe Compose: missing or duplicate CMS media mount.")
    cms_mount = cms_mounts[0]
    permitted = {"type", "source", "target", "read_only", "volume"}
    if (set(cms_mount) - permitted or
            cms_mount.get("type") != "volume" or
            cms_mount.get("source") != "happy_cms_media" or
            cms_mount.get("read_only", False) is not False or
            cms_mount.get("volume", {}) != {}):
        sys.exit("Unsafe Compose: unexpected CMS media mount options.")
    if [m for m in new_mounts if m is not cms_mount] != old_mounts:
        sys.exit("Unsafe Compose: historical PHP mounts changed.")
    if after.get("environment", {}).get("YOOWII_HAPPY_CMS_MEDIA_DIR") != cms_target:
        sys.exit("Unsafe Compose: CMS media directory does not match mount.")
    print("Approved one-time read-write PHP CMS media mount.")


print("Infrastructure guard passed: protected services, networks, volumes and mounts unchanged.")
PY

# A pre-provisioned, named volume is mandatory before the CMS mount
# can ever reach a running container. The deployer must not create one
# implicitly (an empty replacement could hide historical media).
if YOOWII_IMAGE_TAG="$tag" python3 - "$old_model" "$new_model" <<'PY'
import json, sys
with open(sys.argv[1], encoding="utf-8") as file:
    old = json.load(file)
with open(sys.argv[2], encoding="utf-8") as file:
    new = json.load(file)
old_keys = set(old.get("volumes", {}))
new_keys = set(new.get("volumes", {}))
sys.exit(0 if new_keys - old_keys == {"happy_cms_media"} else 1)
PY
then
  cms_volume=yoowii-preprod_happy_cms_media
  [[ "$(docker volume inspect --format '{{.Name}}' "$cms_volume" 2>/dev/null)" == "$cms_volume" ]] || {
    echo "CMS volume must be pre-provisioned by approved infrastructure change: $cms_volume" >&2
    exit 10
  }
  cms_owners="$(docker ps -a --filter "volume=$cms_volume" --format '{{.ID}}')"
  [[ -z "$cms_owners" ]] || {
    echo "CMS media volume already attached to containers; manual reconciliation required" >&2
    exit 10
  }
  echo "Pre-provisioned CMS volume verified: $cms_volume (no existing attachments)"
fi

# Before adopting existing volumes as external, verify they truly exist and
# are the very same named volumes already mounted by the live app containers.
# Never let the release workflow create an empty replacement volume.
for volume in media private_assets; do
  expected_volume="yoowii-preprod_${volume}"
  [[ "$(docker volume inspect --format '{{.Name}}' "$expected_volume")" == "$expected_volume" ]] || {
    echo "Required existing volume missing: $expected_volume" >&2; exit 10;
  }
  actual_volume="$(docker inspect --format "{{range .Mounts}}{{if eq .Destination \"$([[ $volume == media ]] && echo /srv/sylius/public/media || echo /srv/sylius/var/private/print)\"}}{{.Name}}{{end}}{{end}}" yoowii-preprod-php-1)"
  [[ "$actual_volume" == "$expected_volume" ]] || {
    echo "Existing PHP mount does not match protected volume: $volume" >&2; exit 10;
  }
done

# The worker overlay is deliberately not in the base Compose; its lifecycle
# is handled explicitly below. Suppress orphan warnings, never remove orphans.
export COMPOSE_IGNORE_ORPHANS=true

compose=(docker compose --env-file "$dir/.env" -f "$dir/compose.preprod.yml")
healthcheck() {
  local response attempt
  for attempt in $(seq 1 24); do
    response="$(curl --silent --show-error --connect-timeout 3 --max-time 20 \
      -o /dev/null -w '%{http_code}' \
      -H 'Host: preprod.yoowii.com' \
      -H 'X-Forwarded-Proto: https' \
      -H 'X-Forwarded-Host: preprod.yoowii.com' \
      -H 'X-Forwarded-Port: 443' \
      http://127.0.0.1:8086/fr_FR/ 2>&1)" || response="curl failed: $response"
    echo "Healthcheck $attempt/24: $response"
    if [[ "$response" == 200 ]]; then return 0; fi
    sleep 5
  done
  return 1
}

# The worker overlay is an independently approved, root-owned opt-in file.
# Do not implicitly enable it; only reconcile a pre-existing worker.
worker_id=""
worker_was_running=false
worker_stopped=false
worker_reconciled=false
worker_compose=()
worker_ids="$(docker ps -a --filter 'label=com.docker.compose.project=yoowii-preprod' \
  --filter 'label=com.docker.compose.service=worker' --format '{{.ID}}')"
if [[ -n "$worker_ids" ]]; then
  [[ "$(printf '%s\n' "$worker_ids" | wc -l)" -eq 1 ]] || { echo "Ambiguous Messenger workers; manual reconciliation required" >&2; exit 9; }
  worker_id="$worker_ids"
  overlay="$dir/compose.preprod.worker.yml"
  [[ -f "$overlay" && ! -L "$overlay" ]] || { echo "Worker overlay missing or symlinked; deployment blocked" >&2; exit 9; }
  [[ "$(stat -c %u "$overlay")" == 0 ]] && [[ "$(( 8#$(stat -c %a "$overlay") & 8#022 ))" == 0 ]] || {
    echo "Worker overlay must be root-owned and not group/world writable" >&2; exit 9;
  }
  actual_worker_image="$(docker inspect --format '{{.Config.Image}}' "$worker_id")"
  [[ "$actual_worker_image" == "ghcr.io/yoowii/yoowii-php:$old_tag" ]] || {
    echo "Worker image differs from current PHP release; manual reconciliation required" >&2; exit 9;
  }
  worker_state="$(docker inspect --format '{{.State.Status}}' "$worker_id")"
  case "$worker_state" in
    running) worker_was_running=true ;;
    exited|created) ;;
    *) echo "Unsupported worker state: $worker_state" >&2; exit 9 ;;
  esac
  # Compose's overlay must use the same immutable PHP image, never publish ports,
  # and retain the dedicated queue and supplier/mail kill switches.
  worker_compose=(docker compose --profile messenger --env-file "$dir/.env" -f "$dir/compose.preprod.yml" -f "$overlay")
  YOOWII_IMAGE_TAG="$tag" "${worker_compose[@]}" config --quiet
  worker_model="$(YOOWII_IMAGE_TAG="$tag" "${worker_compose[@]}" config --format json)"
  WORKER_MODEL="$worker_model" python3 - "$tag" <<'PY'
import json, os, sys
model = json.loads(os.environ["WORKER_MODEL"])
w = model.get("services", {}).get("worker", {})
if w.get("image") != "ghcr.io/yoowii/yoowii-php:" + sys.argv[1]:
    sys.exit("Worker image must match the PHP deployment image")
if w.get("ports") or w.get("privileged") or set(w.get("networks", {})) != {"internal"}:
    sys.exit("Unsafe worker exposure / network configuration")
env = w.get("environment", {})
required = {"MAILER_DSN": "null://null", "YOOWII_REALISAPRINT_ENABLED": "0",
            "YOOWII_REALISAPRINT_FTP_ENABLED": "0",
            "YOOWII_REALISAPRINT_PRESCRIPT_QUICK_PUBLICATION_ENABLED": "0",
            "YOOWII_REALISAPRINT_QUOTE_ENABLED": "0"}
if any(str(env.get(k)) != v for k,v in required.items()):
    sys.exit("Worker supplier/mail isolation violated")
if "queue_name=yoowii_async" not in str(env.get("MESSENGER_TRANSPORT_DSN", "")):
    sys.exit("Worker dedicated Messenger transport missing")
PY
  echo "Existing worker verified (initial state: $worker_state); will reconcile with PHP"
fi

swapped=false
rollback() {
  local exit_code="${1:-$?}"
  trap - ERR INT TERM
  if [[ "$swapped" == true || "$worker_stopped" == true ]]; then
    echo "Deployment failed (exit $exit_code), reverting Compose and images" >&2
    "${compose[@]}" ps >&2 || true
    # Avoid emitting application log lines to GitHub Actions: they may
    # contain customer or vendor data. Gather logs locally under incident
    # controls if needed; stdout/stderr here is not a secret-safe channel.
    echo "Application logs withheld from CI output (inspect locally if required)" >&2
    local compose_restored=false
    if [[ "$swapped" == true ]]; then
      if cp -p "$backup" "$dir/.compose.preprod.rollback.tmp" &&
         mv -f "$dir/.compose.preprod.rollback.tmp" "$dir/compose.preprod.yml"; then
        compose_restored=true
      else
        echo "CRITICAL: cannot restore previous Compose; manual recovery required" >&2
      fi
    fi
    if [[ "$swapped" == true && "$compose_restored" == true ]]; then
      if YOOWII_IMAGE_TAG="$old_tag" "${compose[@]}" up -d --no-deps --no-build --force-recreate php nginx; then
        healthcheck && echo "Rollback healthcheck passed" >&2 || echo "CRITICAL: rollback healthcheck failed" >&2
      else
        echo "CRITICAL: rollback recreation failed" >&2
      fi
    fi
    if [[ -n "$worker_id" ]]; then
      if [[ "$worker_reconciled" == true ]]; then
        if YOOWII_IMAGE_TAG="$old_tag" "${worker_compose[@]}" up --no-start --no-deps --no-build --force-recreate worker; then
          rollback_worker_id="$(YOOWII_IMAGE_TAG="$old_tag" "${worker_compose[@]}" ps -a -q worker)" || rollback_worker_id=""
          rollback_worker_image=""
          rollback_worker_state=""
          if [[ -n "$rollback_worker_id" ]]; then
            rollback_worker_image="$(docker inspect --format '{{.Config.Image}}' "$rollback_worker_id")" || true
            if [[ "$worker_was_running" == true ]]; then
              docker start "$rollback_worker_id" || echo "CRITICAL: worker rollback start failed" >&2
            fi
            rollback_worker_state="$(docker inspect --format '{{.State.Status}}' "$rollback_worker_id")" || true
          fi
          if [[ "$rollback_worker_image" != "ghcr.io/yoowii/yoowii-php:$old_tag" ]]; then
            echo "CRITICAL: worker rollback image mismatch or missing container" >&2
          elif [[ "$worker_was_running" == true && "$rollback_worker_state" != running ]]; then
            echo "CRITICAL: worker rollback did not restore running state" >&2
          elif [[ "$worker_was_running" == false && "$rollback_worker_state" != created && "$rollback_worker_state" != exited ]]; then
            echo "CRITICAL: worker rollback unexpectedly started stopped worker" >&2
          else
            echo "Worker restored to previous image and initial state" >&2
          fi
        else
          echo "CRITICAL: worker rollback recreation failed" >&2
        fi
      elif [[ "$worker_stopped" == true && "$worker_was_running" == true ]]; then
        docker start "$worker_id" || echo "CRITICAL: worker restart failed" >&2
      fi
    fi
  fi
  exit "$exit_code"
}
trap rollback ERR
# A terminated deployment must use the same recovery path as a command failure.
# The EXIT trap still removes temporary files after rollback completes.
trap 'rollback 130' INT
trap 'rollback 143' TERM

# Stop a running worker before recreating PHP, respecting its 90s grace period.
# On stop timeout/error, abort before swapping Compose or PHP containers.
if [[ "$worker_was_running" == true ]]; then
  worker_stopped=true
  docker stop --timeout 90 "$worker_id"
  # A successful Docker CLI exit alone does not prove the process has stopped.
  # Fail closed before touching PHP/Nginx if the worker remains active.
  stopped_state="$(docker inspect --format '{{.State.Status}}' "$worker_id")"
  [[ "$stopped_state" == exited ]] || {
    echo "Worker failed to stop cleanly (state: $stopped_state)" >&2
    false
  }
fi

echo "Deploying $tag (previous $old_tag), matching committed Compose from stdin"
docker pull "ghcr.io/yoowii/yoowii-php:$tag"
docker pull "ghcr.io/yoowii/yoowii-nginx:$tag"

# Atomic replacement, on the same filesystem. The .env and volumes are untouched.
mv -f "$staged" "$dir/compose.preprod.yml"
swapped=true
YOOWII_IMAGE_TAG="$tag" "${compose[@]}" up -d --no-deps --no-build --force-recreate php nginx
healthcheck || { echo "HTTP healthcheck failed" >&2; false; }
[[ "$(YOOWII_IMAGE_TAG="$tag" "${compose[@]}" ps --status running --services | grep -Ec '^(php|nginx)$')" == 2 ]] \
  || { echo "Application containers are not both running" >&2; false; }

# Reconcile the opted-in worker before publishing the new image tag.
# 'create' preserves a previously stopped worker without starting it.
if [[ -n "$worker_id" ]]; then
  # Mark first: Compose may delete the old container before failing mid-create.
  worker_reconciled=true
  YOOWII_IMAGE_TAG="$tag" "${worker_compose[@]}" up --no-start --no-deps --no-build --force-recreate worker
  worker_new_id="$(YOOWII_IMAGE_TAG="$tag" "${worker_compose[@]}" ps -a -q worker)"
  [[ -n "$worker_new_id" ]] || { echo "Worker recreation returned no container" >&2; false; }
  [[ "$(docker inspect --format '{{.Config.Image}}' "$worker_new_id")" == "ghcr.io/yoowii/yoowii-php:$tag" ]] || {
    echo "Worker recreated with unexpected image" >&2; false;
  }
  if [[ "$worker_was_running" == true ]]; then
    docker start "$worker_new_id"
    [[ "$(docker inspect --format '{{.State.Status}}' "$worker_new_id")" == running ]] || {
      echo "Worker failed to start after recreation" >&2; false;
    }
  else
    worker_new_state="$(docker inspect --format '{{.State.Status}}' "$worker_new_id")"
    [[ "$worker_new_state" == created || "$worker_new_state" == exited ]] || {
      echo "Previously stopped worker unexpectedly started" >&2; false;
    }
  fi
fi

# Persist the image tag last; keep all other .env values and ownership.
env_tmp="$(mktemp "$dir/.env.XXXXXXXX")"
sed "s/^YOOWII_IMAGE_TAG=.*/YOOWII_IMAGE_TAG=$tag/" .env > "$env_tmp"
chown --reference=.env "$env_tmp"
chmod --reference=.env "$env_tmp"
mv -f "$env_tmp" .env
env_tmp=""
trap - ERR
echo "Deployment successful: $tag (Compose and image SHA aligned)"
