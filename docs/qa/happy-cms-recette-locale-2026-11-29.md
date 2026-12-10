# Recette locale Happy CMS — 29 novembre 2026

## Complément : assets et comparaison panier

**NO-GO fusion technique**, les parcours HTTP/navigateur Print Realisaprint et Prescript avec simulations, et la migration d'une copie anonymisée représentative ne sont pas validés. **NO-GO activation CMS**, les tickets #61 à #65 et le défaut de permissions #62 demeurent ouverts. Les conclusions historiques sur le thème manquant et le panier vide sont corrigées par les éléments ci-dessous.

La branche `test/happy-cms-preprod` conserve les commits `081f448`, `305552e` et `c35831f`. Le travail est effectué dans `/tmp/yoowii-happy-preprod-recipe` sur l'arbre combiné, avec bases MySQL 8.4 fictives clonées et services Docker sur un réseau `--internal`. Aucun VPS ni paiement réel ; le navigateur a tenté des scripts Mollie et Adyen, bloqués par le réseau sans accès externe. Aucune connexion fournisseur n'a abouti.

| Fonctionnalité | Résultat | Gravité | Correctif ou suite | Test | Statut |
|---|---|---|---|---|---|
| Installation assets | Le README 2.3.x demande `assets:install`. Les sources `Resources/public` de Happy CMS, Easy CRUD, Sylius Core/UI et JS Translation, et les répertoires `public` d'API Platform, Pagerfanta et TinyMCE sont copiés dans `public/bundles/<nom-du-bundle>`. Contrairement aux liens symboliques de la recette de développement, les fichiers sont réels pour l'image Nginx séparée. | Élevée avant correction | Dockerfile PHP corrigé ; Dockerfile Nginx recopie déjà tout `public/`. | Builds PHP et Nginx | Corrigé |
| Chemins Twig et manifests | `AssetHappyCMSPackage` résout `page-builder.css/js`, `page-builder-preview.js`, `media-form.css/js` et autres vers `/bundles/syliushappycmsplugin/` via son manifest ; TinyMCE est référencé sous `/bundles/tinymce/ext/tinymce/tinymce.min.js`. Les fichiers vides Easy Media sont volontairement fournis par le plugin. | — | Maintenir la vérification à chaque mise à jour fournisseur. | `scripts/ci/assert-happy-bundle-assets.php` | OK |
| Livraison / HTTP | **45 assets** des manifests Happy CMS/Easy CRUD et TinyMCE présents dans PHP et servis en HTTP 200 par Nginx avec sa configuration préprod, sur réseau interne. La CI prépare les deux images localement et contrôle les assets avant publication. | — | Conserver le thème Yoowii et `public/build` existants ; retester les workflows en CI. | Contrôle automatisé de fichiers, manifests et HTTP ; test PHPUnit des fichiers manquants et chemins non sûrs. | OK local |
| Panier préprod vs combiné | Même produit `Tropical Sunset Maxi`, variante `dress_s` / `dress_height_petite`, prix et stock identiques sur fixtures clonées. Une saisie Selenium correcte envoie `POST /en_US/_components/sylius_shop:product:add_to_cart_form/addToCart`, réponse 204 et redirection panier. Chaque base conserve quantité 2, prix unitaire 5 851, total articles 11 702 et total panier 11 813 (unités mineures). CSRF présent et session créée. | — | Aucune correction produit : l'essai précédent effaçait la quantité et invalidait le formulaire avant le clic, sur les deux branches. | Selenium, traces réseau et interrogation SQL | OK |
| Checkout fictif | Fiche classique, panier, adresse, livraison et page de choix de paiement atteints ; `cash_on_delivery` sélectionné par défaut. Aucun paiement ni confirmation de commande. | — | Compléter les parcours spécifiques Print. | Selenium et HTTP | OK partiel |
| Print / Prescript / prix simulés | Dans `happy_integration`, thème Yoowii actif et produit fictif marqué Print sans mapping, homepage, taxon et fiche répondent 200 ; Selenium ouvre la fiche en desktop et mobile et détecte sa section Print, mais celle-ci est vide sans configuration. Les parcours Realisaprint/Prescript et le calcul simulé ne sont pas exécutés. | Critique pour fusion | Préparer produits, mappings et fournisseurs simulés, tester configurations, prix, panier et checkout. | HTTP, Selenium et PHPUnit partiels | Non validé |
| Isolation prod | Homepage HTTP 200 ; chemins CMS builder, pages et médias anonymes 404 ; pas de tables CMS créées dans la base clonée. Un dump des données avant/après accès anonymes CMS est identique. Tests de route, configuration de migration et registre des composants prod passent. Le composant générique admin redirige l'anonyme ; en session admin son contrôleur CMS est introuvable dans le journal, mais la page d'erreur répond 500 car l'instance isolée ne peut pas résoudre Iconify. | Élevée | Tester systématiquement les autres endpoints/actions et sur copie représentative. Une réponse 500 n'est pas une preuve HTTP de 404. | HTTP, configuration Symfony, registre Twig et checksum SQL | Partiel |
| Adyen / console | Les deux branches tentent de charger le script de collecte Adyen et celui de Mollie ; échecs DNS dans le navigateur isolé. Cela ne démontre pas un appel Adyen Express, mais empêche d'affirmer une absence totale de chargements Adyen. | Élevée | Comparer et maîtriser les scripts tiers ; pas de correction de régression CMS démontrée. | Logs Selenium des deux branches | Non validé |
| Contrôles automatisés | **316 PHPUnit, 1 147 assertions, 12 dépréciations** ; PHPStan niveau 9 et ECS réussis. | Faible | Répéter en CI sur la version finale. | PHPUnit, PHPStan, ECS | OK local |

Les preuves sont dans `/tmp/yoowii-happy-next-cart-baseline-corrected.log`, `/tmp/yoowii-happy-next-cart-combined-corrected.log`, `/tmp/yoowii-happy-next-checkout-payment.log`, `/tmp/yoowii-happy-next-build.log`, `/tmp/yoowii-happy-next-nginx.log`, `/tmp/yoowii-happy-next-phpunit.log`, `/tmp/yoowii-happy-next-phpstan.log` et `/tmp/yoowii-happy-next-ecs.log`. Commandes : `docker build` des Dockerfiles préprod, `php scripts/ci/assert-happy-bundle-assets.php public http://assets`, `vendor/bin/phpunit`, `vendor/bin/phpstan analyse --debug --no-progress`, `vendor/bin/ecs check --no-progress-bar`, contrôles HTTP et SQL sur bases jetables.

Avec le thème Yoowii activé sur les fixtures, la homepage et la fiche produit renvoient HTTP 500 en `prod` sur les deux branches, car Iconify ne peut pas être résolu depuis le réseau interne. Ce défaut hors ligne est déjà présent sur preprod ; les résultats panier et checkout ci-dessus utilisent le thème Sylius par défaut. En `happy_integration`, le correctif hors ligne permet le rendu du thème ; captures fictives `/tmp/yoowii-happy-preuves/print-desktop.png` et `print-mobile.png`.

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

## Préparation complémentaire — contrôle d'accès

Un contrôle serveur supplémentaire couvre les routes administrateur Happy CMS identifiées, les routes `media.*` administratives et les composants Live dont le nom contient `happycms`. Il exige les rôles administration et builder. Des tests unitaires ciblés couvrent plusieurs routes et un utilisateur autorisé ; ils ne remplacent pas les tests HTTP authentifiés ni l'inventaire des points d'entrée partagés. La configuration VPS, la migration représentative et les médias persistants ne sont pas validés. **NO-GO activation et fusion** ; voir [la préparation opérationnelle](../operations/happy-cms-preprod-activation.md).

Dans un conteneur Docker local sans réseau, `debug:event-dispatcher kernel.request` confirme l'enregistrement du nouveau contrôle et du garde-fou de publication en `happy_integration`. Ce contrôle ne vérifie pas les parcours HTTP ou la base.


## PR #70 — configuration dédiée

`preprod` et une migration dédiée sont maintenant préparés, avec une opt-in Compose qui reste à `prod` par défaut. Sur MySQL 8.4 synthétique isolé : 18 tables, 21 clés étrangères et schéma Doctrine valide ; aucune copie représentative du VPS disponible. Certaines actions Live de navigation sont autorisées pour un administrateur CMS ; les mutations et les requêtes groupées restent bloquées en attendant leur audit, donc les blocs ne sont pas complètement utilisables. La prévisualisation, les médias, les refus HTTP authentifiés et les non-régressions métier n'ont pas été recettés sur cet arbre. **NO-GO activation et fusion**.

La suite PHPUnit complète sur base MySQL synthétique a réussi en UTC : 326 tests, 1 164 assertions, 12 dépréciations. Un premier passage avec `PHP_DATE_TIMEZONE=Europe/Paris` a produit deux échecs dans `RealisaprintSubmissionMysqlIntegrationTest` ; le comportement des dates de bail doit être investigué, car Compose utilise Europe/Paris. PHPStan niveau 9 et ECS complets passent ; les images PHP et Nginx et la compilation Encore réussissent. Les caches `prod`/`preprod` compilent avec des avertissements Redis indisponible dans cet essai. Les 45 assets CMS sont présents dans l'image PHP, et les répertoires CMS et le manifeste thème sont présents dans Nginx ; leur service HTTP n'a pas été testé ici.


## PR #70 — navigation Live du builder

Le contrôle autorise désormais les actions de navigation du composant `happycms-builder-block-editor` sans mutation persistante (`get`, sélection/annulation, ouverture/fermeture du navigateur de blocs et du panneau IA) aux seuls comptes titulaires des deux rôles. Les actions de mutation, inconnues et groupées restent interdites. Les tests sont unitaires : aucune validation HTTP authentifiée ni comparaison de base n'a encore été faite sur ces chemins. La publication GET du plugin reste bloquée ; une publication sûre nécessite POST, CSRF et traitement XSS. L'import de médias par URL exige une défense SSRF et le recadrage doit être validé. **NO-GO activation et fusion**.


## PR #70 — recadrage et fuseau

Dans un réseau Docker interne, MySQL et comptes fictifs : la liste des pages et les médias répondent 200 au compte CMS, 403 à l'administrateur sans rôle CMS et 302 à l'anonyme. Le recadrage PNG avec jeton valide a créé un média et un fichier ; chaque tentative anonyme ou sans rôle, les jetons manquants/invalides et un SVG ont laissé le nombre de médias inchangé. Les erreurs CSRF natives renvoient HTTP 200 avec `success: false`. Cas unitaires supplémentaires : MIME déclaré trompeur, contenu non image et taille supérieure à 5 Mio. Les essais ne couvrent pas tous les formats, ni la persistance après recréation. Les trois tests de bail fournisseur réussissent désormais en Europe/Paris après normalisation des dates écrites. Les autres fonctionnalités Live, la publication, l'import par URL et la recette complète restent non validés. **NO-GO activation et fusion.**

## PR #70 — contrôle des fichiers assemblés

Sur la branche `7cd8add`, un abonné à l'événement natif `em.before.file.created` contrôle la taille (5 Mio), le MIME détecté et la signature image JPEG/PNG/WebP du fichier final, y compris après assemblage des fragments. Les données de recadrage continuent d'être contrôlées séparément ; l'import par URL reste interdit. Ce contrôle n'est pas une preuve de sécurité complète des fichiers ni une validation HTTP du transfert fragmenté.

Dans un conteneur Docker, sur une base MySQL 8.4 synthétique jetable et un réseau interne, PHPUnit en `Europe/Paris` : 349 tests, 1 189 assertions, 12 dépréciations, dont les tests de bail fournisseur ; PHPStan niveau 9 et ECS réussissent. Trois tests unitaires vérifient une image acceptée, un SVG et un fichier surdimensionné refusés ; l'enregistrement de l'abonné sur l'événement du plugin a été vérifié. La recette HTTP des uploads fragmentés et des contenus hostiles reste à faire.

**Fonctionnalité complète non atteinte : NO-GO activation et fusion.** Les actions Live restent filtrées, la publication par GET est bloquée sans remplacement POST/CSRF, l'import par URL est bloqué ; les modèles amont rendent du HTML brut, et l'action IA écrit directement les données publiées. Les parcours complets, la protection XSS et SSRF et les refus HTTP avec vérification de la base restent à réaliser. Ces résultats ne démontrent pas la résolution de #62 sur tous les chemins ni la non-régression complète de la boutique.

Les builds locaux PHP et Encore ont réussi, ainsi que le build Nginx construit à partir de cette image PHP. Le Dockerfile Nginx émet toujours l'avertissement `InvalidDefaultArgInFrom`. Ces builds n'ont pas été publiés ni déployés.

## Protection des blocs créés par Live — 30 novembre

Un écouteur Doctrine maintient les blocs créés pendant une requête Live Happy CMS à l'état de brouillon, même si le composant natif initialise des données publiées lors de l'ajout, de la copie ou de la génération IA. Une insertion réelle sur MySQL isolé confirme le brouillon en base et l'absence de données et d'état publiés. Le test utilise une transaction annulée et exige explicitement une base dont le nom finit par `_test`. Il ne teste pas une requête HTTP Live authentifiée, ni les mutations sur un bloc existant.

La liste des actions Live autorisées n'a pas encore été élargie ; cette protection ne constitue pas une validation complète du builder. Publication POST/CSRF, HTML, import URL et parcours HTTP demeurent à réaliser. La PR doit rester en brouillon et l'activation reste interdite à ce stade.

Le même contrôle refuse maintenant aussi les modifications Live des champs publiés d'un bloc existant et sa suppression physique ; les modifications de brouillon restent distinctes. Un test MySQL vérifie qu'une tentative de remplacement laisse les données publiées inchangées en base. Les actions Live restent filtrées : ce test isolé ne constitue pas encore une autorisation du builder ni un test HTTP des rôles.

## Mutations Live — test HTTP automatisé

La liste blanche des actions Live est retirée pour les titulaires des rôles administration et CMS ; la vérification d'accès et les contrôles natifs Symfony UX Live restent actifs. Un test HTTP authentifié sur MySQL synthétique vérifie l'ajout, l'édition de brouillon, le déplacement, la suppression, la restauration, deux ajouts groupés et la copie vers une autre locale. Il compare les données publiées, refuse une action GET et une requête sans en-tête Live, et vérifie les refus d'un administrateur sans rôle CMS et d'un anonyme. Ce test est lancé explicitement en CI sur une base CMS dédiée et exige `YOOWII_CMS_INTEGRATION_TESTS=1`.

La publication reste bloquée : le mécanisme POST avec CSRF n'est pas encore implémenté et le garde GET reste actif. La prévisualisation et la protection HTML contre XSS ne sont pas validées ; ce lot ne constitue pas un feu vert à l'activation du CMS. L'import par URL reste bloqué. La PR demeure Draft.

## Préparation de la publication POST

`PublishDrafts` reproduit la méthode privée du contrôleur Happy CMS 2.3.5 : pour les locales sélectionnées, les données et propriétés de prévisualisation sont copiées vers les champs publiés ; les blocs marqués supprimés sont retirés définitivement et l'événement natif `ContentPublishedEvent` est émis après `flush`. Les blocs restaurés sont conservés et les autres locales restent inchangées. Les tests unitaires couvrent notamment une nouvelle publication et un brouillon nul.

Ce service n'est pas encore relié à une route ni aux boutons et ne contrôle pas lui-même les droits, le canal ou le CSRF. **La publication reste bloquée** par `PublicationGuardSubscriber` : cette préparation ne démontre aucun parcours HTTP fonctionnel et ne constitue pas un feu vert d'activation. La sanitation HTML et les URL potentiellement dangereuses restent aussi à traiter avant toute exposition des contenus publiés.

Un test MySQL d'intégration vérifie également que le service copie un brouillon vers `published_data` et que la modification ultérieure du brouillon ne change pas la version publiée. Il s'agit d'un appel direct au service, non d'une requête HTTP ni d'un essai des boutons ; le critère de publication depuis le builder reste non satisfait.

## Sanitation ciblée du rendu des blocs

Le composant officiel `symfony/html-sanitizer` est appliqué sur l'événement natif `happy_cms_block.render_block` pour les champs HTML des blocs natifs connus, en aperçu comme en rendu publié. Les éléments sûrs, classes et URL relatives sont conservés ; scripts, attributs d'événement, styles en ligne et médias `data:` sont retirés. Les liens CTA sont limités aux URL relatives et aux schémas HTTP(S), mailto et tel. Les tests couvrent notamment script, attributs d'événement, SVG, lien `javascript:` encodé, image relative, rendu Twig CTA et contenu d'accordéon.

Cette protection est ciblée : les blocs personnalisés, le HTML des réponses oEmbed et les autres sorties CMS ne sont pas couverts par ce contrôle. Elle retire les styles en ligne et peut donc modifier l'apparence d'un contenu riche ; sa compatibilité doit être recettée. Elle ne constitue pas un audit XSS complet. La publication POST et son interface restent absentes et le garde GET reste actif : **NO-GO activation**.

## Publication et dépublication POST — recette isolée

Une surcharge Twig et le script `public/happy-cms/publication.js` raccordent la confirmation native de publication à une route POST et ajoutent la dépublication à la barre du builder. Le contrôleur exige les deux rôles, un jeton CSRF propre à l'opération et à la page, une ressource page existante, son canal actif et des locales de ce canal. Le GET historique reste bloqué. La dépublication applique l'état natif global `unpublished` à la page, pour toutes ses locales, sans effacer les données publiées ; les pages sans canal doivent être modifiées pour en choisir un.

Le test HTTP authentifié sur MySQL synthétique crée une page par le formulaire natif, ajoute et modifie des blocs, vérifie l'aperçu, publie, vérifie le rendu public et les colonnes publiées, modifie le brouillon, republie puis dépublie. Il compare les données lors des refus de GET, CSRF absent ou invalide, rôles, ressource, canal et locale. Les lectures avec un second noyau HTTP utilisent `READ UNCOMMITTED` uniquement pour voir la transaction de fixture dans la base jetable. Le test Chromium séparé exécute le script réel sur une page de test et vérifie que les clics produisent les formulaires POST attendus ; il n'est pas un test navigateur de bout en bout contre le serveur HTTP.

L'import par URL, le HTML oEmbed et les blocs personnalisés restent hors couverture de sécurité ; les styles en ligne des blocs natifs assainis peuvent être modifiés. La PR reste Draft et la recette complète avant activation n'est pas terminée.

## Rendu oEmbed — contrôle ciblé

Une surcharge Twig utilise `OembedSanitizerExtension` pour retirer scripts, attributs d'événement, `srcdoc` et URL de média dangereuses du HTML oEmbed. Les iframes HTTP(S) sont conservées dans un bac à sable sans `allow-same-origin`; les attributs de conteneur sont limités et le ratio est converti en nombre. Les tests couvrent les charges hostiles, une iframe et la résolution de la surcharge par Symfony. Un aperçu Chromium local confirme le conteneur 16:9 ; le fournisseur fictif était volontairement inaccessible, donc cet aperçu ne démontre pas la lecture d'une vidéo réelle.

Cette protection peut empêcher les fournisseurs oEmbed qui exigent des scripts dans la page parente, des formulaires ou d'autres permissions d'iframe. Leur compatibilité réelle reste à vérifier. Les iframes HTTP(S) peuvent contacter leur hôte depuis le navigateur ; aucune politique de destinations n'est encore appliquée aux fournisseurs. Les blocs personnalisés et les autres sorties/URL CMS ne sont pas couverts par ce lot ; la couverture XSS et l'import URL restent incomplets. Ne pas considérer le CMS prêt à être activé.

## Import d'images par URL — recette locale complémentaire

La route native `media.uploadLink` vérifie toujours la session, les rôles CMS et le jeton CSRF du fournisseur. Un listener remplace l'URL par un fichier temporaire avant `MediaManager::doCreateMedia` : Messenger appelle un client `NoPrivateNetworkHttpClient`, sans proxy, qui contrôle la résolution et l'IP de connexion ainsi que chaque redirection. Seules les URL HTTP(S) sans identifiants sont acceptées ; le téléchargement est limité à trois redirections, 5 Mio, 5 secondes d'inactivité et 15 secondes par requête. Le contenu doit être reconnu comme JPEG, PNG ou WebP, puis passe aussi par `UploadedImageSubscriber`. Le fichier temporaire est supprimé après réponse. Si le listener n'est pas chargé, le garde refuse la route : après modification du code, reconstruire le cache Symfony et vérifier son enregistrement.

Sur MySQL Docker synthétique et stockage temporaire, un test HTTP authentifié avec client réseau simulé importe un PNG et vérifie les données et le fichier. Les refus sans CSRF, avec CSRF invalide, anonyme, administrateur sans rôle CMS, GET, adresse loopback, métadonnées et schéma `file:` ne modifient pas les médias. Les tests simulés couvrent aussi les redirections publique et privée, une IP connectée privée, les identifiants dans l'URL, les fichiers usurpés et la taille. Ils ne constituent pas une recette réseau réelle avec DNS contrôlé ou rebinding. La route accepte uniquement les images : l'import natif d'URL oEmbed non image reste indisponible et nécessite une adaptation distincte sécurisée ; la compatibilité des images distantes réelles reste à vérifier. La persistance après recréation de conteneur n'a pas été vérifiée.

PHPUnit complet : 380 tests, 1 268 assertions, 13 dépréciations et 6 tests ignorés puis test CMS exécuté séparément ; le groupe CMS avec MySQL isolé compte 8 tests, 250 assertions et 16 dépréciations. Ces chiffres précèdent l'ajout d'un test unitaire supplémentaire de redirection publique. **NO-GO activation** : les blocs personnalisés et autres rendus XSS, oEmbed non image, recette CMS/boutique complète, copie anonymisée représentative, restauration et protection effective de préproduction restent à vérifier.

## Champs TinyMCE dans les vues et grilles d'administration

Les modèles fournisseur `field/tinymce/show.html.twig` et `grid.html.twig` rendaient `data` avec `raw`. Les surcharges utilisent désormais la même politique d'assainissement que les champs riches des blocs natifs. Les tests conservent paragraphes et texte fort et rejettent scripts, attributs d'événement et URL `javascript:` ; le noyau CMS de test résout effectivement les deux surcharges (3 tests, 17 assertions). Cette vérification ne couvre pas les blocs personnalisés, les autres modèles `raw`, tous les contextes d'URL ou de script, ni un contrôle visuel des contenus enrichis. La politique retire les styles en ligne : faire une recette de compatibilité avant activation.

## JSON de configuration du gestionnaire médias

Le modèle fournisseur `media/easy_media/config.html.twig` plaçait du JSON brut dans une balise `script`. La surcharge active les options JSON d'échappement HTML : une valeur contenant `</script>` ne peut plus terminer la balise, et les données, routes et options restent identiques après décodage. Le test utilise une valeur hostile et vérifie aussi la résolution de la surcharge par le noyau CMS (2 tests, 11 assertions dans l'environnement isolé). Cette correction ne couvre pas les autres contextes JavaScript ou les blocs personnalisés.

## Capacité locale et obstacle oEmbed

L'inventaire local relève 8,0 Gio disponibles sur la partition racine à 99 %, 40 % des inodes utilisés. Docker indique 138,2 Go d'images, 8,512 Go de conteneurs, 61,15 Go de volumes et 95,41 Go de cache de construction ; ces totaux comprennent des données et caches d'autres projets et des couches partagées. Aucun volume, base ou fichier privé n'a été supprimé ; les valeurs récupérables affichées par Docker ne sont pas une preuve qu'une suppression est autorisée. Surveiller la capacité avant chaque build.

L'import oEmbed non image reste bloqué. Le listener `RemoteImageImportSubscriber::fetch` remet uniquement un fichier image validé au fournisseur ; `MediaManager::doCreateMedia` ouvre une URL avec `exif_imagetype` avant de sélectionner `createFromOembed`, et ce dernier construit lui-même `Embed`. Lever le contrôle et rendre l'URL brute réactiverait donc une ouverture réseau préalable hors du client Yoowii. Un raccordement sûr doit intercepter aussi la découverte oEmbed et toutes ses requêtes secondaires, puis créer les métadonnées compatibles avec le stockage natif ; la sécurité d'un seul téléchargement d'image ne suffit pas. Aucun fournisseur réel ni rebinding DNS n'a été testé ici. **NO-GO activation globale.**

## Liens du fil d'Ariane SEO

La surcharge `front/seo/block-breadcrumb.html.twig` utilise le même contrôle d'URL que les CTA avant de créer un lien. Les destinations HTTP(S) et relatives valides restent cliquables ; une cible dont le protocole est dangereux, y compris encodé en entité HTML, devient du texte. Le test vérifie les liens normaux, les valeurs hostiles et la résolution du modèle par le noyau CMS (2 tests, 8 assertions). Les autres sorties de liens et les blocs personnalisés ne sont pas déclarés couverts pour autant.

## Prévisualisation oEmbed EasyCrud

La prévisualisation EasyCrud utilisait séparément le filtre fournisseur `oembed_html` avec `raw` et insérait directement les dimensions dans un style. La surcharge assainit maintenant ce HTML avec `yoowii_safe_oembed` et convertit les dimensions en nombres. Le test vérifie l'iframe mise en bac à sable et le retrait des scripts, attributs d'événement et fragments CSS hostiles ; le noyau CMS charge effectivement la surcharge (2 tests, 9 assertions après régénération du cache). Les fournisseurs qui exigent des scripts dans la page parente peuvent être affectés. Cette correction ne valide pas les destinations d'iframe, les requêtes de découverte ni l'import oEmbed non image, qui restent à traiter.

## Builds isolés en CI

La partition locale dispose d'environ 4 Gio et reste saturée en pourcentage. Le workflow CI construit désormais les images PHP/Encore puis Nginx sur un runner GitHub, sans publication d'image ni déploiement. Leur réussite doit être vérifiée sur le commit de tête ; la présence du job ne constitue pas un résultat de build. Les données, volumes et caches des autres projets restent conservés.

## Transport réseau partagé — travail en cours

Le téléchargement d'images utilise désormais `SafeRemoteFetcher`, qui centralise les limites de taille et de durée et le client de protection réseau existant. Un adaptateur PSR-18 pour le crawler Embed est préparé ; il n'est pas encore raccordé au gestionnaire de médias. Les tests simulés couvrent le transport d'une réponse JSON, le refus d'une redirection privée et d'une IP connectée privée, ainsi que les tests existants du téléchargement d'image. Ils ne valident pas une découverte oEmbed complète, un rebinding DNS réel ou une persistance oEmbed. L'import oEmbed reste bloqué et le statut reste **NO-GO**.

## Import oEmbed raccordé — validation ciblée

Dans le dépôt principal, la découverte oEmbed utilise Embed via le transport PSR-18 borné et protégé contre les destinations privées ; les images reconnues conservent le gestionnaire natif. Le gestionnaire adapté persiste les métadonnées et assainit le HTML avant sa restitution à l'aperçu média. Le test HTTP sur MySQL jetable, avec réseau simulé, importe un PNG puis une vidéo oEmbed, vérifie la persistance et les données de l'aperçu, et confirme le refus d'une découverte secondaire privée sans nouvelle ligne. Les tests simulés couvrent aussi les redirections et IP connectées privées. Ils ne démontrent pas un rebinding DNS réel, un fournisseur réel, ni un parcours navigateur complet. Le stockage de démonstration local est décrit dans `docs/operations/happy-cms-local.md`. La recette globale et l'activation restent **NO-GO**.

Validation ciblée : 21 tests réseau et HTTP, 106 assertions et 10 dépréciations, incluant JPEG, PNG et WebP ; le test HTTP authentifié utilise MySQL isolé. Les métadonnées d'aperçu comprennent une iframe assainie ; aucune interaction Chromium ou lecture de vidéo réelle n'a été effectuée dans ce lot.

## Lots 1 et 2 — validation de la section produits, 8 décembre 2026

Cette actualisation est fondée sur la confirmation utilisateur du 8 décembre, pour la branche `feat/happy-cms-preprod-activation` et le commit `e5c819fc`. Elle clôt la recette fonctionnelle des lots 1 et 2 du bloc « Section produits Yoowii », sans modifier les conclusions des autres chantiers ni valider l'activation globale du CMS.

| Contrôle | Validation manuelle dans le navigateur, déclarée par l'utilisateur | Contrôle automatisé / limite |
| --- | --- | --- |
| Sources manuel, taxon, nouveautés, meilleures ventes, derniers produits commandés, promotions | Les six modes fonctionnent. | Tests du résolveur et fixtures Doctrine MySQL isolées : ordre, visibilité, dates, commandes et promotion ; pas de données de vente inventées. |
| Grille et carrousel | Validés, y compris pagination, autoplay et responsive. | Tests Twig et JavaScript ciblés ; ces tests ne remplacent pas la validation visuelle utilisateur. |
| Prix | Affichage validé, y compris les prix des sections produits. | Tests Twig ciblés pour le mode « Prix sur configuration » des produits Print. |
| Brouillon, publication et republication | Cycles validés par l'utilisateur. | Test d'intégration de persistance et republication des paramètres dynamiques sur MySQL isolé. |
| Qualité et images | Sans objet pour la recette utilisateur. | Sur `e5c819fc`, les contrôles CI `quality`, `container-build`, `isolated-rollback` et `validate-worker` sont réussis. Les essais locaux Happy CMS ont réussi sur MySQL éphémère, avec dépréciations PHPUnit. |

La validation utilisateur ci-dessus ne constitue pas une nouvelle recette des parcours Print/checkout, de l'ensemble des médias et permissions CMS, ni de la restauration et de l'activation préproduction. Les réserves propres à ces domaines restent celles documentées dans les sections précédentes.

La CI prépare une base CMS isolée pour une liste explicite de tests HTTP et de persistance, mais cette liste ne comprend pas `DynamicProductSectionIntegrationTest` : ses fixtures MySQL ont été exécutées localement dans le conteneur PHP sur une base éphémère, pas démontrées par le contrôle CI vert. L'intégrer à cette liste lors d'un prochain changement de workflow permettrait de répéter automatiquement cette couverture.
