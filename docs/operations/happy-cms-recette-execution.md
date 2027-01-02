# Environnement local unifié et recette Happy CMS

> Archive historique : le Compose de recette décrit ci-dessous a été retiré. Voir [l'environnement local actuel](local-compose.md) avant toute opération.

La configuration utilise le socle `compose.yml` et sa surcharge `compose.happy-local.yml`, toujours ensemble et avec le nom de projet indiqué. Elle exploite le dépôt courant et les volumes existants ; elle ne construit pas une nouvelle base. L'image PHP locale compatible `yoowii-pr70-oembed-php:local`, les dépendances Composer et les assets doivent être présents. La surcharge peut sélectionner une autre image avec `YOOWII_HAPPY_LOCAL_PHP_IMAGE`.

```sh
cd /home/yassine/apps/yoowii/yoowii
docker compose -p yoowii-happy-local -f compose.yml -f compose.happy-local.yml up -d --no-build
```

Arrêt sans suppression des conteneurs ni volumes :

```sh
docker compose -p yoowii-happy-local -f compose.yml -f compose.happy-local.yml stop
```

Ne pas utiliser `sylius:install`, de fixtures, `down -v`, ou le volume de la base historique d'origine. Le MySQL utilisé est `yoowii_historical_clone` sur `yoowii-historical-clone-db-20261201`. Les volumes sont `yoowii-historical-clone-media-20261201` (médias publics), `yoowii-historical-clone-print-20261201` (Print privé) et `yoowii-happy-local_happy_media` (CMS). Le projet historique `yoowii` et son volume `yoowii_mysql-data` ne sont pas raccordés. Le port HTTP est lié à `127.0.0.1`. PHP et MySQL restent sur un réseau interne ; le mail est neutralisé, aucun worker n'est lancé et les paiements du clone sont désactivés. Le service Mailhog hérité du socle démarre mais le mailer n'y est pas raccordé.

- Boutique : http://localhost:18086/fr_FR/
- Administration : http://localhost:18086/admin/login
- Pages CMS : http://localhost:18086/admin/pages/
- Médias CMS : http://localhost:18086/admin/happy-cms-media/medias/

La passerelle Realisaprint autorise uniquement les lectures et calculs explicitement listés. Elle refuse notamment `save_configuration` et `create_order`. Le panier Prescript qui dépend de `save_configuration` reste un chantier Print indépendant ; vérifier séparément ses devis, son panier et son checkout dans un environnement fournisseur approprié. Ne pas assouplir les restrictions pour la recette CMS.

## Sauvegarde et restauration

Le 2 décembre, PHP et Nginx ont été arrêtés et la liste des processus MySQL ne montrait aucun client applicatif. La sauvegarde privée `backups/happy-clone-consistent-20261202-010823/` comprend le dump transactionnel du clone, les trois archives de fichiers et leurs empreintes SHA-256. Ne pas commiter ni partager ces fichiers qui peuvent contenir des données personnelles. Configuration locale et secrets ne figurent pas dans ces archives ; les sauvegarder séparément et de manière sécurisée avant toute migration vers une autre machine.

Le dump a été restauré dans un conteneur MySQL isolé sans réseau et à stockage temporaire. Un export ordonné des données de toutes les tables et les définitions de colonnes comparées par `information_schema` sont identiques à la source. Les dumps complets ne sont pas identiques octet pour octet : MySQL explicite certaines déclarations de jeu de caractères à la restauration ; les propriétés de colonnes vérifiées sont identiques. Les trois archives ont été extraites dans des répertoires temporaires, puis comparées à leurs contenus. Après un arrêt/démarrage complet, les données SQL et les empreintes des fichiers des trois volumes correspondent aux données sauvegardées. La homepage a répondu HTTP 200. Ces contrôles ne remplacent pas une recette fonctionnelle dans la restauration isolée.

## Exécution du scénario préparé

Le script ci-dessous utilise Chromium, le compte CMS de recette et des lectures SQL via `docker exec` dans le conteneur MySQL local. Il crée une page et deux blocs identifiés par `yoowii-recette-` suivi d'un identifiant aléatoire. La base par défaut est le clone ; un runner isolé peut définir `YOOWII_CMS_MYSQL_CONTAINER` et une base dont le nom se termine par `_test`. Il faut un MySQL accessible par `mysql -uroot` sans mot de passe dans ce conteneur et un serveur HTTP de recette sur l'interface loopback du runner. Le script ne doit pas viser une base ou une application de production.

```sh
npm install --prefix /tmp/yoowii-playwright --no-save playwright
/tmp/yoowii-playwright/node_modules/.bin/playwright install chromium
export NODE_PATH=/tmp/yoowii-playwright/node_modules
export YOOWII_CMS_TEST_USERNAME='compte-de-recette'
read -rs -p 'Mot de passe CMS de recette : ' YOOWII_CMS_TEST_PASSWORD; echo
export YOOWII_CMS_TEST_PASSWORD
node tests/browser/happy-local-smoke.cjs
unset YOOWII_CMS_TEST_PASSWORD
```

`YOOWII_BROWSER_BASE_URL` peut changer le port HTTP loopback ; `YOOWII_BROWSER_HEADFUL=1` affiche Chromium. Les identifiants ne doivent pas être enregistrés dans le dépôt. Le script utilise le navigateur pour la connexion et les formulaires et appelle les endpoints du builder et de publication avec la session authentifiée : les interactions visuelles correspondantes restent à vérifier manuellement. Il ne supprime pas automatiquement les données ; après chaque essai, retrouver **uniquement** l'identifiant affiché et supprimer cette page de recette depuis l'administration, après l'avoir dépubliée. En cas d'échec, la page peut encore être publiée : vérifier son état avant nettoyage. Ne pas toucher aux pages commerciales. Si le test s'interrompt avant de connaître l'ID, rechercher le marqueur affiché.

Le script a été vérifié syntaxiquement uniquement ; il n'a pas encore été exécuté dans un navigateur. Ses sélecteurs et le parcours de bout en bout restent à confirmer et éventuellement corriger sur le runner autorisé. Les contrôles automatisés PHP locaux ont réussi : 90 tests, 198 assertions et 10 tests ignorés, dont des tests nécessitant une base isolée.

## Checklist ChatGPT Desktop

1. Se connecter avec le compte de recette et ouvrir une page fictive identifiable ; vérifier titre, slug et champs SEO.
2. Dans le builder, ajouter deux blocs, les modifier, enregistrer et vérifier l'aperçu.
3. Publier, ouvrir l'URL publique, modifier un bloc puis republier et vérifier le nouveau contenu.
4. Dépublier, vérifier que l'URL publique n'expose plus la page, puis supprimer seulement la page fictive.
5. Vérifier visuellement la homepage, son header, son méga-menu et sa recherche. La route et le thème actuels sont conservés ; l'architecture future des sections partagées est décrite dans [le diagnostic](happy-cms-consolidation-2026-12-02.md).
