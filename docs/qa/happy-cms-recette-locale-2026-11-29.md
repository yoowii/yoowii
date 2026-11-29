# Recette locale Happy CMS — 29 novembre 2026

## Actualisation : arbre combiné preprod + PR #69

**NO-GO fusion technique et NO-GO activation CMS.** Le panier, les parcours Print et le checkout n'ont pas été validés ; un défaut de permissions CMS est confirmé. Les éléments ci-dessous actualisent les résultats historiques plus bas.

Références après `git fetch origin --prune` : `origin/preprod` `3446a5d9dfdd6dbf24b188c6da1440eca7f335ae`, #69 `bd40972558978b8430d5bf608038623068d8e7da`. Fusion locale sans conflit `081f448936f6b024f51c04cf11056c92c89cf92f` dans `/tmp/yoowii-happy-preprod-recipe`, branche `test/happy-cms-preprod`. Avant les ajouts de recette, diff par rapport à preprod : **70 fichiers, +3 328 / −142**. Aucun changement aux branches de référence, push, fusion de PR ou déploiement.

Commit local de recette : `305552e` (configuration d'icônes, test d'isolation et rapport). Ce rapport est également recopié dans le répertoire de travail initial à la demande, sans modifier ses autres fichiers.

Base MySQL 8.4, Redis et Selenium jetables sur réseau Docker interne ; les données sont fictives. Aucune base ou volume partagé ni VPS. Aucune connexion fournisseur ni paiement réussi : le navigateur a tenté de charger les scripts Mollie et Adyen, mais le réseau interne a empêché la résolution DNS.

| Fonctionnalité | Résultat | Gravité | Correctif ou suite | Test | Statut |
|---|---|---|---|---|---|
| Composer et images | `composer validate --strict --no-check-publish`, Encore, builds PHP et Nginx réussis. | — | Répéter sur les commits retenus. | Composer et builds Docker | OK |
| Assets du thème | Script fourni réussi sur chaque image ; répertoires identiques. 48 références du manifest et 2 entrypoints existent ; CSS/JS versionnés, manifests et entrypoints shop renvoient 200 depuis l'image Nginx servie par un serveur statique interne. | — | Répéter via configuration Nginx complète ; vérifier tous les assets utilisés. | Script, comparaison, vérification des fichiers et HTTP | OK partiel |
| Migration / schéma | Schéma Sylius sur base vierge puis seule migration CMS : 18 tables. Mappings et schéma Doctrine synchronisés. | Élevée | Une copie anonymisée représentative n'était pas disponible ; vérifier l'ordre des migrations sur cette copie. | SQL et `doctrine:schema:validate` | Partiel |
| Isolation prod | Cache réussi, routes CMS et composants Twig CMS absents ; namespace CMS absent de la configuration des migrations. Une seconde base vide contient toujours zéro table après `cache:clear`. La migration déjà exécutée sur l'autre base apparaît `migrated, not available`, non disponible. | Élevée | Répéter dans l'artefact de déploiement et contrôler tous les points d'entrée. | Nouveau `ProductionIsolationTest`, consoles Symfony et SQL | OK partiel |
| Administration hors ligne | L'admin échouait en 500 sur la résolution d'Iconify. Correction locale : `config/packages/happy_integration/ux_icons.yaml` désactive le service distant et ignore les icônes manquantes ; l'admin et les pages répondent 200. | Moyen | Si les icônes sont nécessaires, les installer localement ; aucune modification de prod. | Test de configuration et HTTP | Corrigé localement |
| Administrateur et brouillon | Selenium ouvre dashboard, menu CMS, liste et builder ; création d'une page non publiée, modification et relecture du titre `fr_FR` réussies. | — | Tester contenu et navigation multi-pages. | HTTP et Selenium | OK partiel |
| Publication | Sur une page existante : GET `publish=1`, paramètre répété, tableau, POST simple et tableau renvoient 403 ; dump de toutes les données CMS identique avant/après. | P0 avant activation | Tester autres voies, comptes explicitement autorisés, dépublication, CSRF et intégrité (#61). | HTTP authentifié et comparaison SQL | Partiel |
| Permissions | Compte fictif avec seulement `ROLE_ADMINISTRATION_ACCESS` et sans rôle CMS : édition et builder accessibles ; modification du titre d'un brouillon acceptée et relue. | P0 | Corriger l'autorisation serveur et tester l'absence d'écriture. Résultat documenté dans [#62](https://github.com/yoowii/yoowii/issues/62#issuecomment-7258348838). | HTTP authentifié | Échec confirmé |
| Actions Live | Builder et panneau ouverts ; ajout d'un bloc WYSIWYG vide sur le brouillon fictif par Selenium, un enregistrement de bloc constaté. Déplacement, copie, suppression, rechargement et droits par cible/locale restent à valider. | P0 avant activation | Tester les mutations et refus (#64). | Selenium et comptage SQL partiels | Non validé |
| Médias | JPEG, PNG, WebP fictifs acceptés ; SVG, texte et SVG déguisé en JPEG refusés. Seuls 3 fichiers et 3 enregistrements acceptés restent ; anonyme redirigé 302. >5 Mio rejeté comme upload invalide : la limite applicative n'est pas démontrée. | P1 avant activation | Tester le seuil 5 Mio, les droits, l'aperçu, la persistance et la séparation fichiers privés ; voir [#65](https://github.com/yoowii/yoowii/issues/65#issuecomment-7258350190). | HTTP multipart et inspection fichiers/DB | Partiel |
| HTML / XSS | Non testé. | P0 avant activation | Assainissement et tests persistés navigateur (#63). | Aucun | Non validé |
| Boutique | Homepage, liens taxons et fiche produit fictif répondent 200 ; Selenium ouvre la homepage en desktop et mobile. Tentative d'ajout au panier : panier toujours vide, quantité/total non validés. Recherche, Print, configurateurs et checkout hors ligne non couverts. | Critique pour fusion | Diagnostiquer et comparer à preprod avec les mêmes fixtures ; terminer les parcours sans fournisseurs réels. | HTTP et Selenium partiels | Non validé |
| Fournisseurs / console | Le navigateur tente les scripts Mollie et Adyen ; échecs DNS sur le réseau interne. Adyen Express désactivé ne garantit pas l'absence du script analytique Adyen. | Élevée | Comparer avec preprod et maîtriser les scripts externes pour une console propre. | Logs Selenium | Non validé |
| PHPUnit | Combiné : **315 tests, 1 144 assertions, 12 dépréciations**. Preprod isolée : 305 tests, 1 120 assertions, 12 dépréciations. Les 7 messages distincts relevés sont les mêmes dans les deux suites. | Faible | Traiter les dépréciations communes. | PHPUnit complet et `--display-deprecations` | OK avec dépréciations |
| PHPStan 9 / ECS | Les deux contrôles réussissent sur l'arbre de recette ; la dernière assertion ajoutée a été vérifiée par PHPUnit complet. | — | Relancer en CI sur l'arbre final. | PHPStan `--debug --no-progress`, ECS | OK |

### Comparaison avec l'installation officielle

Le [README Happy CMS 2.3.x](https://github.com/agence-adeliom/sylius-happy-cms-plugin/blob/2.3.x/README.md) téléchargé est identique, SHA-256 compris, au README du paquet 2.3.5 installé. L'installation est adaptée : bundles, routes, imports et migration CMS sont réservés à `happy_poc`/`happy_integration`, afin de respecter l'interdiction d'activation en prod. Les imports Easy CRUD/CMS, routes, classes, firewall d'aperçu avant shop et rôle builder pour le super-admin sont présents. Le guide donne ce rôle à tout administrateur ; la restriction locale est volontaire, mais n'empêche pas le défaut #62.

Le guide demande `assets:install` : absent de la première recette, il a été exécuté localement (`assets:install --symlink --relative public`). Les images prod ne contiennent pas les assets publics CMS, cohérent avec leur désactivation actuelle mais insuffisant pour une future activation. Les classes déjà générées sont conservées ; aucune migration globale n'est exécutée sur une base partagée. Yarn/Encore a été utilisé. Une réponse boutique testée présente un seul `X-Frame-Options: sameorigin` ; l'aperçu iframe complet et les autres serveurs restent à vérifier.

### Preuves et commandes

Captures fictives temporaires : `/tmp/yoowii-happy-preuves/home-desktop.png`, `home-mobile.png`, `builder.png`, `block-browser.png`, `cart-product.png`. Logs : `/tmp/yoowii-happy-final-phpunit-last.log`, `/tmp/yoowii-happy-baseline-phpunit-ready.log`, `/tmp/yoowii-happy-final-phpstan-new.log`, `/tmp/yoowii-happy-final-ecs-new.log`, `/tmp/yoowii-happy-final-build.log`, `/tmp/yoowii-happy-final-nginx.log`, `/tmp/yoowii-happy-browser-web.log`.

Commandes principales : `git worktree add`, `git merge --no-ff`, `composer validate`, `doctrine:schema:create` sur base vierge, `doctrine:migrations:execute` sur la seule migration CMS, `doctrine:schema:validate`, `assets:install`, `cache:clear`, `debug:router`, `debug:config doctrine_migrations`, `debug:twig-component`, PHPUnit, PHPStan, ECS, builds Docker et `scripts/ci/assert-compiled-theme-assets.sh`. Aucune publication réelle n'a été déclenchée. Le test de permissions a modifié seulement un brouillon fictif.

## Résultats de la première recette (historique)

## Décisions

**NO-GO fusion technique à ce stade** : les parcours essentiels et la compatibilité avec le dernier `preprod` ne sont pas suffisamment vérifiés. Le build ne livre pas le thème recompilé dans les images finales. Les résultats ci-dessous ne justifient aucune fusion ou déploiement.

**NO-GO activation CMS** : les tickets de sécurité #61 à #65 sont ouverts et leurs critères ne sont pas validés. Ne pas exposer `happy_integration` publiquement, retirer le garde-fou ou effectuer de publication réelle.

## Périmètre et conditions

- PR #69 : commit `6262289b21522c706e5281573aecb5232a092a14` dans un clone temporaire ; PR #67 : `e5a82ab5ed453854e2cab9d77a726a4363fe5540` ; `origin/preprod` relevé par Git : `3446a5d9dfdd6dbf24b188c6da1440eca7f335ae`. La référence locale initiale était en retard. Ancêtre commun : `307331b52baa52f1f0033d241e5a87d6315d4890`. `git merge-tree` ne signale aucun conflit textuel ; aucune fusion effective ni recette de l'arbre combiné n'a été réalisée. Les PR sont en brouillon, #69 cible #67, et #67 cible `preprod`.
- Copie de travail initiale et fichiers non commités préservés. Les dépendances PHP utilisées pour les tests proviennent d'une copie du répertoire vendor de la branche #67 ; le build de l'image PHP a réinstallé les dépendances de production depuis le lock.
- MySQL 8.4 dédié sur réseau Docker séparé, sans port publié ni volume existant, base jetable `happy_recipe_test`. Aucune donnée réelle ni accès VPS. Le schéma Sylius a été créé sur base vierge, puis seule la migration CMS explicite a été exécutée. Ce n'est pas un test de mise à niveau d'une base existante.
- Serveur HTTP local sur le réseau Docker dédié, sans port publié. Aucune publication réelle ni paiement réel réalisé.

## Résultats

Les gravités ci-dessous concernent les anomalies ou les vérifications manquantes ; « non testé » ne signifie pas échec observé. Aucun test automatisé n'a été ajouté pendant cette recette.

| Fonctionnalité | Résultat et anomalie | Gravité | Correction / validation nécessaire | Test ajouté |
|---|---|---|---|---|
| Composer / bundles | Lock et build image : installation production réussie ; Happy CMS 2.3.5 déclaré ; bundles CMS réservés à `happy_poc` et `happy_integration`. | — | Répéter sur l'arbre fusionné. | Aucun |
| Doctrine et migrations | Schéma Sylius vierge créé puis migration CMS exécutée : 18 tables CMS. `doctrine:schema:validate` : mappings valides et schéma synchronisé. | Élevée, validation incomplète | Tester ordre et migrations sur copie anonymisée représentative Sylius/PayPal ; vérifier explicitement les migrations découvertes et le démarrage en prod. Pas de migration partagée. | Aucun |
| Routes et cache | `cache:clear` réussit en prod et en `happy_integration`. Aucune route correspondant à `happy_cms`, `happy-cms` ou `/admin/builder` dans le routeur prod. Builder présent en intégration : GET/POST `/admin/happy-cms-builder/{resource}/{id}`. | Élevée, vérification partielle | Automatiser l'absence de toutes les routes CMS et migrations dans l'artefact prod sur l'arbre combiné. | Aucun |
| Publication GET/POST et paramètres multiples | Tests unitaires ciblés réussis (9 tests, 14 assertions, incluant rôle et matcher). Le garde-fou inspecte les clés `publish` de query/form, y compris valeurs tableaux. Aucun test HTTP authentifié ni vérification avant/après en base. | P0 avant activation | Tester GET, POST, paramètres répétés et tableaux avec compte autorisé et contenu publié ; vérifier refus et absence de mutation ; traiter #61. | Aucun |
| Accès anonyme | Builder réel et builder avec `publish=1` : HTTP 302 ; liste des pages : HTTP 302. | Élevée, vérification partielle | Vérifier la destination, tous les endpoints, et les rôles authentifiés. La route builder déclare `_sylius.permission: false` : cela ne prouve pas une vulnérabilité, mais impose l'audit des autres contrôles (#62). | Aucun |
| Permissions / Live | Non testé en HTTP authentifié. Inventaire partiel : builder GET/POST, CRUD pages, médias, actions Live de déplacement/suppression/restauration/copie/ajout de blocs et arbre des pages. | P0 avant activation | Inventorier tous les endpoints et mutations, tester compte sans permission, cible/locale et absence de modification après refus (#62, #64). | Aucun |
| Back-office et traductions | Connexion fictive, menu, CRUD pages, blocs, brouillon, fr_FR et navigation non testés. | Élevée | Réaliser le parcours navigateur authentifié et tests fonctionnels. | Aucun |
| Médias | Configuration : JPEG/PNG/WebP, 5 Mio, SVG absent de la liste ; stockage Flysystem public. Upload, taille, MIME réel, aperçu et séparation fichiers privés non testés. | P1 avant activation | Tester uploads hostiles et valides, droits, CSRF, stockage et accès privé (#65). | Aucun |
| HTML / XSS | Rendu non testé ; #63 reste ouvert. | P0 avant activation | Politique d'assainissement côté serveur et tests persistés dans le navigateur, y compris URL dangereuses. | Aucun |
| Boutique / checkout | Homepage, menu, catalogue, fiches, configurateurs, prix simulés, panier, checkout hors ligne et Stimulus non testés. | Critique pour fusion | Parcours HTTP et navigateur avec données fictives et fournisseurs simulés ; comparer avec `preprod`. | Aucun |
| PHPUnit | 311 tests, 1 122 assertions, 30 dépréciations ; succès sur PHP 8.4.28 dans Docker. | Faible | Analyser les dépréciations ; comparer sur l'arbre combiné et `preprod`. | Aucun |
| PHPStan / ECS | PHPStan niveau 9 : aucun résultat ; ECS : aucune erreur. PHPStan exécuté en mode debug sur l'hôte ; ECS dans Docker. | — | Répéter sur l'arbre combiné. | Aucun |
| Encore / images | Build Encore réussi ; images PHP et Nginx construites. Nginx signale `InvalidDefaultArgInFrom`. | Élevée | Corriger le Dockerfile et vérifier les assets dans les deux images. | Aucun |
| Assets du thème dans les images | Le build produit `public/themes/yoowii-theme/app.d97b9401.css`, absent de l'image PHP ; `app.css` versionné et les assets `public/build` sont présents. Le Dockerfile ne copie depuis l'étape assets que `public/build` ; Nginx copie le répertoire public de PHP. | Élevée | Copier le thème compilé depuis l'étape assets, vérifier les manifests et chaque fichier référencé dans PHP et Nginx, puis tester le rendu. | Aucun |

La CI de #69 est indiquée réussie dans la demande ; le contrôle GitHub des statuts combinés n'a renvoyé aucun statut et ne permet pas de la confirmer indépendamment ici.

## Suite avant décision

1. Réunir sans réécriture de l'historique #69 dans #67 et le dernier `preprod` dans un arbre de validation, puis répéter les contrôles ; les branches et PR existantes n'ont pas été modifiées.
2. Corriger et tester la livraison du thème dans les images et effectuer la non-régression boutique complète, sans fournisseur réel.
3. Réaliser les tests CMS authentifiés, médias et sécurité, et la migration sur copie représentative isolée. Documenter tout défaut ; conserver les blocages de publication.
4. Pour la fusion technique uniquement, démontrer routes CMS absentes et migrations CMS non découvertes/non exécutées en prod, et absence de régression critique. L'activation exige en plus la résolution et validation des tickets #61 à #65.
