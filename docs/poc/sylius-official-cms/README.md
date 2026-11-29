# Audit préalable — Sylius CMS officiel

Date : 29 novembre 2026. Décision : **arrêt avant installation**, conformément au critère demandé. Ce document est un audit statique partiel, pas une recette du CMS ni une preuve d'exploit en conditions réelles. Le POC Happy CMS et son garde-fou ne sont pas modifiés.

## Périmètre et reproductibilité

- Référence locale `chore/upgrade-sylius-2-3` : `103d5979` ; elle était indiquée en retard d'un commit sur sa branche distante au début de l'audit. Aucun fetch n'a été effectué.
- Branche `poc/sylius-official-cms`, worktree `/tmp/yoowii-official-cms`, créée à partir de cette référence locale.
- Code officiel examiné : [v1.2.0, commit a1800ea](https://github.com/Sylius/CmsPlugin/tree/a1800eaa6927ec909faca9227644916cf6a28951), téléchargé séparément dans `/tmp/yoowii-cms-source`. C'est la dernière stable relevée ; 2.0.0-alpha.1 est une préversion. Les [notes 1.2.0](https://github.com/Sylius/CmsPlugin/releases/tag/v1.2.0) annoncent Sylius 2.3 et une CI correspondante.
- Audit Happy CMS consulté dans `/tmp/yoowii-happy23/docs/poc/happy-cms-2-3/securite.md` et `decision.md` ; version examinée 2.3.5.
- Aucun package installé, aucune base ou stockage média de POC créé, aucune migration, aucun démarrage applicatif ni test HTTP. Ces étapes dépendaient d'un audit favorable. Aucun appel fournisseur ou paiement, déploiement, push ou PR.

## Critère d'arrêt : XSS non maîtrisé

1. [MediaType](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Form/Type/MediaType.php) expose `name` comme texte éditable ; les templates boutique [file](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/templates/shop/media/show/file.html.twig) et [video](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/templates/shop/media/show/video.html.twig) l'affichent avec `|raw`. La route boutique [media](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/config/routes/shop/media.yaml) et le contrôleur de rendu constituent un chemin potentiel vers le visiteur. Un nom contenant du HTML actif peut donc être interprété si un média concerné est accessible et rendu. L'exploitabilité exacte selon permissions, résolution des médias et configuration reste à tester ; aucun test dynamique n'a été réalisé.
2. [RenderContentRuntime](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Twig/Runtime/RenderContentRuntime.php) décode les entités HTML ; [ContentParser](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Twig/Parser/ContentParser.php) remplace certaines fonctions autorisées mais n'assainit pas le HTML ; [RenderContentExtension](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Twig/Extension/RenderContentExtension.php) déclare le résultat sûr pour HTML. Le contenu traduit des médias utilise ce chemin. La validation complète et les configurations d'éditeur doivent encore être vérifiées : ne pas supposer qu'un éditeur WYSIWYG constitue une sanitisation serveur.
3. [UploadEditorImageAction](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Controller/Action/Admin/UploadEditorImageAction.php) accepte notamment `image/svg+xml`, puis stocke le fichier sans sanitisation SVG visible dans cette action. Son exposition effective, les contrôles en amont et les en-têtes de service restent à établir ; c'est un risque supplémentaire, pas une preuve d'exploitation. Le contrôleur média accepte aussi une disposition `inline` en paramètre : vérifier les types effectivement servis et l'isolation d'origine.

Ces chemins ne sont pas maîtrisés par la configuration Yoowii actuelle. Une correction limitée aux deux `raw` ne suffit pas à valider toutes les entrées HTML, URL, SVG et voies de rendu. Avant une nouvelle tentative : correctif amont ou adaptation locale auditée, assainissement serveur à liste autorisée et validation des URL, politique stricte d'upload et d'origine de service, puis tests XSS et de non-régression. Informer le mainteneur par le canal de sécurité indiqué dans le dépôt, sans publication de détail exploitable ; aucun signalement n'a été envoyé.

## Compatibilité et impacts statiques

| Sujet | Constat | Limite |
| --- | --- | --- |
| Composer | [composer.json 1.2.0](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/composer.json) : PHP `^8.2`, Sylius `^2.0`, API Platform State `^4.0.3`, League CSV `^9.1`, Sylius Telemetry `^1.0`, UX Quill `^3.6`. PHP 8.4 et Sylius 2.3.3 satisfont les contraintes directes ; Symfony 7.4 est annoncé compatible avec Sylius 2.3. | Aucune résolution Composer complète ni exécution avec le lock Yoowii : compatibilité effective non démontrée. |
| Doctrine | [Migration MySQL initiale](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/src/Migrations/Version20250418063555.php) : tables CMS pour pages, traductions, blocs, médias, configurations JSON, modèles et associations, clés étrangères vers canaux, produits et taxons. Migration PostgreSQL distincte. | Aucun diff de schéma, migration ou rollback exécuté ; collision et impact sur données existantes non vérifiés. |
| Routes et authentification | [Routes](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/config/routes.yaml) sous le préfixe admin Sylius et boutique localisée. CRUD pages, blocs, collections, médias et modèles avec `permission: true`. La configuration Yoowii impose `ROLE_ADMINISTRATION_ACCESS` sur le préfixe admin. | Routes compilées, API, permissions fines et accès directs non testés. `permission: true` ne démontre pas à lui seul une séparation des rôles éditoriaux. |
| CSRF et publication | PageType comporte `enabled` et `publishAt` dans le formulaire de page ; la publication passe potentiellement par modification de cette ressource. | Génération des routes CRUD, méthodes et jetons de création, modification, publication, suppression, composants Live et upload non vérifiés en exécution. Ne pas conclure qu'ils sont protégés. |
| Médias | Adaptateurs Flysystem distincts image, vidéo et fichier ; l'uploader écrit les octets et génère normalement un chemin aléatoire, avec option de nom original. | Limites, types, collisions, contrôle d'accès et stockage public à vérifier sur toutes les voies. Aucun stockage isolé configuré. |
| Télémétrie | [Politique 1.2.0](https://github.com/Sylius/CmsPlugin/blob/v1.2.0/TELEMETRY_POLICY.md) : collecte obligatoire lorsque le plugin est installé et actif avec Sylius ; versions, plugins et classification d'environnement possibles ; elle annonce exclure données personnelles, commandes et secrets. | Examiner l'implémentation, destination, fréquence et conditions réseau avant acceptation ; la politique ne prouve pas le contenu effectif des transmissions. |

## Capacités et comparaison provisoire

Le code contient des éléments de contenu (titre, texte, médias, grille/carrousel de produits, produits par taxon, liste de taxons) et les notes 1.2.0 annoncent insertion et réorganisation. Cela indique une composition par éléments en administration, mais ne démontre ni un éditeur visuel équivalent à Happy CMS, ni toutes les opérations souhaitées, ni le respect effectif des canaux. Les formulaires de page exposent traductions, canaux, activation et date de publication ; slug et métadonnées existent dans le modèle traduit. Brouillons, prévisualisation et comportement réel restent à tester.

| Critère | CMS officiel 1.2.0 | Happy CMS 2.3.5 audité |
| --- | --- | --- |
| Installation | Compatibilité déclarée, non installée ici | Résolution et schéma initialement explorés dans son POC |
| Sécurité | XSS et SVG à maîtriser ; CSRF et rôles non démontrés | Publication possible par GET dans le code examiné, garde-fou local actif ; autres écritures et `raw` à auditer |
| Composition | Éléments et réorganisation documentés dans code/notes ; capacité réelle non testée | Builder présent ; sécurité et fonctions métier non validées |
| Dépendances | Quill, CSV, API Platform, télémétrie entre autres | Voir audit de compatibilité Happy existant |
| Performance, maintenance, personnalisation | Non mesurées ; effort correctif et maintenance du durcissement à estimer | Pas de comparaison chiffrée fiable |

**Recommandation : ne pas adopter ni déployer l'un ou l'autre en l'état.** Une alternative à étudier est une composition Yoowii limitée : page et sections typées ordonnées (hero, produits, catégories, services, FAQ, CTA), formulaires Sylius protégés, données structurées et traductions, publication explicite, templates Twig échappés et sélection catalogue locale filtrée par canal/visibilité. Elle évite de construire un éditeur visuel complet mais transfère à Yoowii la maintenance des formulaires, médias, migrations, autorisations et tests ; coût à chiffrer après cadrage. Un CMS tiers corrigé pourrait également être réévalué après validation des correctifs.

## Reprise et recette nécessaires

Après maîtrise vérifiée des risques et nouvelle décision d'audit : résoudre Composer sur la référence actualisée ; isoler MySQL et tous les volumes médias ; vérifier routes, permissions par rôle, CSRF et requêtes directes ; tester HTML, SVG, URL et uploads adverses ; migrer uniquement la base isolée. Puis réaliser les blocs et la homepage demandés et tester brouillons, traductions, SEO, canaux, catalogue, performances/requêtes, responsive, PHPUnit, PHPStan 9, ECS, Docker/assets et non-régression Print/panier/checkout hors ligne. Aucun résultat de ces tests n'est revendiqué ici ; les paiements sandbox restent indisponibles.
