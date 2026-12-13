# Happy CMS — audit préalable de préproduction

**État : non exécuté sur le VPS ; activation et migration non autorisées.** Cette fiche décrit les preuves à recueillir, elle ne remplace ni une recette complète ni une décision d'activation. Le seul examen de `compose.preprod.yml` ne prouve pas l'état réel du serveur, de Plesk ou du réseau. Une copie anonymisée représentative et une restauration récente n'ont pas été fournies.

## Identification et configuration réellement actives

Un opérateur identifie d'abord le projet Compose Yoowii, ses conteneurs PHP, Nginx et, s'il existe, son worker, ainsi que l'image immuable de chacun. Il ne touche pas aux autres sites Plesk. Dans les commandes ci-dessous, les identifiants sont choisis explicitement après identification ; ne pas copier un nom hypothétique. Les commandes listent seulement les variables non secrètes et les montages : ne pas publier les sorties complètes de `docker inspect`, `docker compose config`, les URL de base ou les secrets.

```sh
# Remplacer par les identifiants du seul projet Yoowii, après vérification.
php_container=IDENTIFIANT_PHP_YOOWII
nginx_container=IDENTIFIANT_NGINX_YOOWII
worker_container=IDENTIFIANT_WORKER_YOOWII

docker inspect --format '{{.Name}} image={{.Config.Image}} state={{.State.Status}} health={{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$php_container" "$nginx_container"
docker inspect --format '{{.Name}} {{range .Mounts}}{{.Name}}:{{.Destination}}:{{.RW}} {{end}}' "$php_container" "$nginx_container"
docker exec "$php_container" sh -c 'printf "APP_ENV=%s APP_DEBUG=%s MEDIA_DIR=%s\n" "$APP_ENV" "$APP_DEBUG" "$YOOWII_HAPPY_CMS_MEDIA_DIR"'
docker exec "$php_container" sh -c 'php bin/console debug:router --no-debug 2>/dev/null | grep -E "media.uploadLink|sylius_happy_cms_admin"'
docker exec "$php_container" sh -c 'php bin/console debug:event-dispatcher em.before.file.created --no-debug 2>/dev/null | grep -E "RemoteImageImportSubscriber|UploadedImageSubscriber"'
# Si un worker existe déjà : vérifier son image, sa file et ses montages, sans le démarrer.
docker inspect --format '{{.Name}} image={{.Config.Image}} state={{.State.Status}} {{range .Mounts}}{{.Name}}:{{.Destination}}:{{.RW}} {{end}}' "$worker_container"
docker exec "$worker_container" sh -c 'printf "APP_ENV=%s APP_DEBUG=%s MEDIA_DIR=%s\n" "$APP_ENV" "$APP_DEBUG" "$YOOWII_HAPPY_CMS_MEDIA_DIR"'
```

Ces commandes n'activent pas le CMS ; Symfony peut générer son cache local lors d'une commande console. Si le worker est absent ou arrêté, noter cet état et ne pas le démarrer pour l'audit. Vérifier également sa commande effective et la file consommée sans exposer de DSN ou de corps de message. Comparer les images PHP/worker, environnements, cache et volume CMS ; vérifier l'accès en écriture du processus applicatif et la conservation des données après recréation **uniquement dans un environnement isolé**. Le chemin `/srv/sylius/var/happy-cms-media` n'est pas le volume Sylius `public/media` : vérifier comment les fichiers CMS sont servis, les droits et la sauvegarde des deux volumes. Confirmer les healthchecks et leur résultat effectif ; une configuration Compose seule ne démontre pas leur exécution.

## Accès réseau et Plesk

Relever, sans publier de configuration comportant des secrets, les interfaces et ports réellement écoutés, les règles de pare-feu, le proxy Plesk et la règle d'accès applicable au domaine et à ses routes CMS. Depuis un poste externe non autorisé distinct du réseau privé, tester IPv4 **et** IPv6, HTTPS avec le nom et SNI attendus, et toute adresse ou port direct réellement exposé. Consigner date, origine, URL sans paramètres sensibles, statut HTTP et résultat attendu. Tester également une session autorisée. Un DNS privé, un nom difficile à deviner, une redirection de connexion ou un `403` sur une seule route ne prouvent pas que l'ensemble de la préproduction est inaccessible : inclure médias, aperçu, routes CMS, services alternatifs et accès directs. Si l'accès est ouvert au-delà de la politique voulue, corriger la protection dans une intervention séparée avant activation.

## Copie représentative et migration isolée

1. Identifier avec le responsable de données la source, la date et le périmètre d'une sauvegarde cohérente de la base Sylius et des deux volumes médias. Vérifier son intégrité et la présence des informations de restauration sans exposer les identifiants ni déplacer des données clients non anonymisées vers un environnement non approuvé.
2. Anonymiser selon une procédure validée par le responsable des données, y compris données personnelles libres, commandes, fichiers et secrets ; préserver les clés, relations, versions et cardinalités nécessaires au test. Documenter les limites de représentativité. Une base vierge synthétique ne remplace pas cette copie.
3. Restaurer la copie dans une instance MySQL jetable, hors réseau de la préproduction et avec identifiants distincts. Vérifier identité de la base cible avant toute commande d'écriture. Conserver à part la sauvegarde initiale et ses empreintes.
4. Relever en lecture seule l'historique Doctrine, comparer migrations exécutées et disponibles et documenter toute divergence. Contrôler les clés étrangères existantes et l'absence de lignes orphelines pertinentes avant puis après la migration. Sur la **copie isolée seulement**, appliquer les migrations prévues, vérifier le schéma et les migrations répétées, puis tester création, publication et médias ; conserver les résultats et les versions exactes.
5. Restaurer à nouveau la sauvegarde initiale dans une seconde instance isolée et comparer schéma, historique, comptages et fichiers témoins. Exercer le retour au code et aux volumes précédents sur cette instance ; la migration CMS n'est pas supposée réversible par une simple remise de l'image applicative.

Les outils de sauvegarde et de restauration existants et leurs conditions sont décrits dans [la fiche supervisée](../preprod-supervised-release-runbook.md) et [la procédure de migration](preprod-database-migration.md). Aucun script de restauration ne doit cibler une base ou un volume partagés pendant cet exercice.

## Décision et retour arrière

Avant toute demande d'activation distincte : obtenir un responsable, une fenêtre, une CI verte sur le commit livré, les résultats CMS et boutique, une sauvegarde fraîche vérifiée de la base et des volumes, une restauration isolée réussie, un plan de retour arrière revu et les preuves de restriction réseau. Conserver l'image, la configuration et les montages précédents sans divulguer les secrets ; arrêter l'opération en cas d'écart. Un retour arrière des données exige une décision tenant compte des écritures intervenues depuis la sauvegarde ; ne jamais restaurer automatiquement une sauvegarde sur une base partagée. Toute activation, migration VPS ou intervention Plesk requiert une validation explicite séparée.
