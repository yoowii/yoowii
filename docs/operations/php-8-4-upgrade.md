# Lot 2 — PHP 8.4

Branche issue de `preprod` à `c2e238e`. Les images applicatives passent de PHP 8.3 à 8.4 ; Sylius reste en 2.2.13, Symfony en 7.4 et Stripe en 2.0.3. `composer.json` garde `^8.3`, qui accepte PHP 8.4 ; `composer.lock` est inchangé. Aucun CMS, migration Doctrine ou changement du code des configurateurs n'est inclus.

## Changements

- `docker/php/Dockerfile`, `compose.yml` et `compose.override.dist.yml` : base PHP 8.4 pour dev et variante fixuid/Xdebug.
- `docker/preprod/php.Dockerfile` : étapes Composer et runtime PHP 8.4 ; ajout de `ftp` et `pcntl` dans l'image finale. Le conteneur de dev installe également FTP et PCNTL. Redis, Poppler et Ghostscript restent installés.
- `.github/workflows/ci.yml` : tests PHP 8.4, extensions requises et `composer check-platform-reqs`.
- `.github/workflows/build-preprod.yml` : contrôle des extensions et outils PDF dans l'image finale avant publication ; les garanties de smoke test, de publication et de déploiement restent en place.

L'image finale locale construite utilise PHP 8.4.28 et contient notamment `intl`, `gd`, `exif`, `zip`, `pdo_mysql`, `redis`, `Zend OPcache`, `ftp` et `pcntl`, ainsi que `pdftotext` et `gs`. Composer signale aussi les extensions ctype, curl, dom, fileinfo, iconv, mbstring, openssl, sodium et XML nécessaires : `composer check-platform-reqs --no-dev` réussit dans l'image finale. L'extension FTP est nécessaire à `RealisaprintFtpTransport` lorsqu'il est activé ; sa présence ne valide pas un transfert réel.

## Vérifications locales

Toutes les installations et les tests ont utilisé des paramètres synthétiques. MySQL et Redis étaient isolés ; aucun volume de préproduction ou de production n'a été monté. Aucun appel à un fournisseur ou prestataire de paiement n'a été effectué. L'image `ghcr.io/sylius/sylius-php:8.4-alpine` est disponible ; les builds locaux PHP production, PHP dev et Nginx ont réussi. Le build fixuid/Xdebug est indiqué ci-dessous après son résultat.

- Composer : installation complète avec scripts et vérification des exigences réussies sous PHP 8.4 ; le lock n'a pas été résolu à nouveau. Composer valide les contraintes déclarées, ce n'est pas une preuve de compatibilité fonctionnelle de chaque plugin.
- Symfony : `about` en dev, `cache:warmup` prod, routes principales, Print, administration et callbacks de paiement vérifiés. L'image finale en lecture seule démarre avec des répertoires temporaires et Redis de test ; `php-fpm -t` et `nginx -t` réussissent, et Nginx → PHP-FPM renvoie HTTP 302 sur `/`.
- Assets : build Yarn production réussi dans le build Docker. Les fichiers générés ne sont pas committés.
- Qualité : 303 tests PHPUnit, 1 110 assertions, aucun échec ; PHPStan niveau 9 et ECS réussis. Le scan syntaxique de `src` avec PHP 8.4 ne relève pas de dépréciation de type nullable implicite. L'exécution de PHPUnit signale 13 dépréciations : notamment proxies Doctrine et lazy ghosts, version MySQL sans troisième composant dans le DSN de test, Liip Imagine, configuration du plugin Mollie, routeur XML et contraintes File Symfony. Deux dépréciations File sont déclenchées par un formulaire Yoowii ; aucune correction métier n'a été effectuée dans ce lot. Examiner ces alertes avant de futures mises à jour majeures.
- Non-régression : 37 scénarios Behat sur panier, sélection de paiement, checkout hors ligne, taxons, fiches produit, taxes et promotions passent sur réseau interne ; deux scénarios compte client passent avec l'accès à Iconify. Les tests PHPUnit couvrent notamment méga-menu, routes admin, calculs et fournisseurs simulés, Prescript et snapshots. Ils ne constituent pas une recette visuelle exhaustive ni un parcours Prescript complet.
- Le worker de l'image finale a consommé brièvement une file Doctrine vide et dédiée, fournisseurs désactivés, avant son arrêt automatique. Un premier essai avec système de fichiers intégralement en lecture seule a signalé l'absence d'un répertoire média inscriptible ; le second utilisait un stockage média temporaire et a réussi. Aucune file existante n'a été consommée.
- `docker compose ... config --quiet` a validé la configuration préproduction et worker avec variables fictives, sans démarrage du projet. Les tests isolés des scripts de rollback et de contrôle/préflight Messenger ont réussi ; `bash -n scripts/preprod/deploy-vps.sh` réussit. Les healthchecks MySQL et Redis existants ne sont pas modifiés ; les services de test ont répondu à leurs vérifications. Aucun test n'a été effectué sur le VPS ou Plesk.

## Limites et risques

Les paiements Stripe, PayPal, Mollie et Adyen ne sont pas configurés : seules leurs dépendances, routes et couvertures automatisées disponibles sont vérifiées. Les paiements sandbox, callbacks et leur rejeu restent à valider une fois des environnements de test explicitement configurés. La comparaison Doctrine avec une copie représentative anonymisée et la recette complète en conditions de préproduction restent nécessaires ; aucune migration n'a été exécutée.

L'espace client dépend toujours d'Iconify : hors réseau avec cache vide, un scénario peut échouer comme sous PHP 8.3. Un correctif séparé avec icônes locales ou repli est recommandé. L'avertissement CLI de fuseau horaire vide apparaît dans les images locales lorsque `PHP_DATE_TIMEZONE` est absent ; Compose préproduction le définit. Vérifier également la configuration réelle des workers, du stockage média et de l'extension FTP dans l'image effectivement déployée, sans supposer que l'image locale sera celle du VPS.

Le passage à PHP 8.4 prépare Sylius 2.3 et Happy CMS 2.3, mais ne valide ni ne réalise leur installation. Les dépréciations de proxies Doctrine et de lazy objects devront être réévaluées dans ce chantier.

## Reproduction locale

Depuis un checkout isolé, construire les images sans publication :

```sh
docker build -f docker/preprod/php.Dockerfile -t yoowii-php84-check:local .
docker build -f docker/preprod/nginx.Dockerfile --build-arg YOOWII_PHP_IMAGE=yoowii-php84-check:local -t yoowii-nginx84-check:local .
docker build -f docker/php/Dockerfile -t yoowii-php84-dev:local .
```

Exécuter l'application et les commandes `composer install`, `composer check-platform-reqs`, `make quality` et les tests métier dans un projet Docker séparé, avec MySQL et Redis neufs, `APP_ENV=test`, transport mail nul et tous les fournisseurs désactivés. Ne pas utiliser `compose.preprod.yml` avec ses volumes externes pour cet exercice. Vérifier la présence des extensions dans l'image finale, le démarrage dev/prod, le worker sur une file vide dédiée et les parcours commerciaux avec des données synthétiques.

## Retour arrière

Avant toute mise en service, conserver les images PHP et Nginx précédentes, les configurations et une sauvegarde vérifiée, puis tester une restauration isolée. Revenir à la paire d'images PHP 8.3/Nginx antérieure par la procédure d'exploitation après validation ; vérifier le démarrage des workers et la compatibilité des fichiers et du cache. Ce lot n'introduit pas de migration de base, mais ne pas restaurer une base automatiquement ni perdre les écritures intervenues. Toute publication ou opération VPS exige une autorisation distincte.
