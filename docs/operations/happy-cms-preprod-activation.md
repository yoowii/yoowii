# Happy CMS : préparation de la recette en préproduction

**NO-GO : la configuration `preprod` est préparée, mais la recette reste incomplète et aucune instance VPS ne doit être activée.** `prod` reste sans CMS. Les environnements `happy_poc` et `happy_integration` restent réservés à une base isolée. Le contrôle ajouté sur les routes CMS identifiées exige à la fois `ROLE_ADMINISTRATION_ACCESS` et `ROLE_HAPPY_CMS_CONTENT_BUILDER` ; il ne constitue pas un audit exhaustif des routes partagées, des composants Live ou des mutations. Il ne remplace pas les tests HTTP authentifiés. Le garde-fou de publication existant reste en place, sans garantir le blocage des autres voies de changement d'état.

## Décisions à prendre avant activation

- Vérifier un contrôle d'accès indépendant du nom de domaine (VPN, authentification HTTP ou liste IP) sur Plesk/Nginx et tous les points d'entrée, puis tester son contournement. L'état réel du VPS n'a pas été vérifié.
- Inventorier les routes CMS, les points d'entrée Easy CRUD partagés (notamment tri et autocomplétion), les composants Live et les mutations de publication/dépublication. Couvrir anonymes, administrateurs sans rôle et titulaires des deux rôles par des tests HTTP et comparer les données avant/après chaque refus. Auditer aussi les aperçus et les contenus non publiés (#61–#64).
- `preprod` réapplique explicitement les blocs de production (proxy, Doctrine, routage, logs, icônes et Redis), charge les bundles et routes CMS et utilise `APP_DEBUG=0`. Le Compose conserve `prod` par défaut ; l’activation nécessitera `YOOWII_APP_ENV=preprod` pour PHP et worker, après levée des blocages. Ne pas modifier la homepage ni activer le routage public sans revue spécifique.
- Vérifier les limites d'upload, les types réellement contrôlés côté serveur et les chemins de téléchargement ; refuser les SVG non assainis (#65). Le réglage isolé actuel autorise JPEG, PNG et WebP jusqu'à 5 Mio mais ne prouve pas la sécurité de tous les endpoints.

## Base et médias

La migration `HappyCmsPocMigrations\\Version20261128225141` est volontairement limitée aux environnements isolés et à une base de test. Ne pas modifier ses garde-fous ni la découvrir en production. La migration distincte `HappyCmsPreprodMigrations\\Version20261129180000` est découverte uniquement en `preprod` ; elle exige explicitement `APP_ENV=preprod`, `YOOWII_HAPPY_CMS_MIGRATION_APPROVED=1` et `YOOWII_HAPPY_CMS_MIGRATION_DATABASE` égal au nom réel de la base. Ne pas conserver ces deux dernières variables dans la configuration permanente des conteneurs. Avant d'en créer une nouvelle, inventorier en lecture seule la base réellement utilisée, l'historique Doctrine, les tables CMS, les versions et les clés étrangères Sylius ; tester l'ordre et les collisions sur une copie anonymisée représentative isolée. Ne jamais utiliser `schema:update --force`, ni exécuter automatiquement une migration au build. Aucune migration sur base partagée n'est autorisée dans cette intervention.

`YOOWII_HAPPY_CMS_MEDIA_DIR` configure le stockage Flysystem local dans l'intégration isolée. Compose prépare le volume dédié `happy_cms_media` à `/srv/sylius/var/happy-cms-media` pour PHP et worker, distinct des fichiers Print privés. Avant recette, vérifier sa création et ses droits d’écriture sous `www-data` ; vérifier l'accès HTTP, les restrictions et la persistance après recréation des conteneurs. Sauvegarder les médias avec la base. Les chemins et volumes de `yoowii/infra-deploy` doivent être vérifiés dans une PR séparée avant utilisation.

## Procédure à finaliser avant déploiement

1. Identifier les volumes existants et effectuer une sauvegarde cohérente base et médias ; vérifier une restauration isolée.
2. Valider les images PHP et Nginx, leurs assets et la configuration ; ne pas modifier les volumes MySQL, Redis ou Print existants.
3. Préparer le volume médias et le contrôle d'accès externe, puis configurer explicitement le même environnement pour PHP, workers et commandes.
4. Après approbation opérationnelle, exécuter séparément une migration dédiée, préalablement testée sur copie représentative ; ne jamais lancer les migrations au build.
5. Démarrer, vérifier les healthchecks et les parcours CMS et Sylius sans fournisseurs ni paiements réels.
6. En cas d'incident, couper l'accès externe au CMS, revenir aux images et à la configuration précédentes, redémarrer PHP et workers et invalider caches/opcache ; restaurer base et médias ensemble si nécessaire après analyse. Ne pas supprimer de volume. Tester cette procédure avant la recette.

## Validation restante

Composer, PHPUnit complet, PHPStan 9, ECS, builds Encore/PHP/Nginx, caches `prod` et `preprod`, routes, bundles, Doctrine, migrations et assets doivent être validés sur l'arbre final. Tester pages, brouillons, blocs, traductions, aperçu et médias avec comptes distincts, puis homepage, catalogue, produit, Print simulé, panier et checkout hors ligne. Aucune preuve de migration représentative, de persistance des médias ou de protection effective du VPS n'est disponible dans cette branche. Voir le [rapport de recette](../qa/happy-cms-recette-locale-2026-11-29.md) et les issues #61 à #66.

## Examen du dépôt de déploiement

Le dépôt `yoowii/infra-deploy` a été consulté à `8259aa6` : son workflow de déploiement récupère `compose.preprod.yml` du commit applicatif demandé et appelle le script VPS `/usr/local/sbin/yoowii-deploy-preprod`. Le dépôt ne démontre pas la configuration effective de Plesk, des protections réseau ni des volumes du serveur. Il faut inspecter ces éléments avant de proposer une modification infrastructure ; aucune PR infrastructure n'est prête. L'audit de l'environnement ne doit pas afficher les secrets.

## Résultats du travail sur la PR #70

- Dans Docker, les caches `prod` et `preprod` compilent en mode sans debug ; Redis était volontairement indisponible et les avertissements correspondants restent à vérifier avec un Redis réel. Les tests de configuration vérifient que les routes et migrations CMS restent absentes en `prod`.
- Sur MySQL 8.4 isolé avec un schéma Sylius synthétique créé localement, la migration CMS a créé 18 tables et 21 clés étrangères ; `doctrine:schema:validate` réussit. Cet essai ne remplace pas une copie anonymisée représentative ni le contrôle de l'historique et des collisions sur la vraie base.
- Les actions Live du builder sont accessibles aux administrateurs CMS, avec séparation des brouillons et des données publiées. La publication et la dépublication des pages passent par une route POST avec CSRF lié à l'opération et à la page ; le GET historique reste interdit. L’import par URL reste interdit ; le recadrage reste soumis aux contrôles serveur et CSRF. Les autres ressources, les sorties HTML non couvertes et les mutations CRUD restent à auditer (#61–#65).
- Les routes Easy CRUD partagées sont actuellement réservées aux administrateurs ayant aussi le rôle CMS en environnement CMS : vérifier les conséquences fonctionnelles sur les autres interfaces.
- La suite complète et les tests HTTP authentifiés, le stockage persistant après recréation, les accès médias et les parcours de boutique doivent être validés avant toute activation. Ne pas interpréter un cache compilé ou une migration synthétique réussie comme un feu vert.

## Activation future et retour arrière

Après levée des blocages, sauvegarde et restauration vérifiée : créer et contrôler le volume médias, vérifier la restriction réseau, choisir des images PHP/Nginx du même commit, définir `YOOWII_APP_ENV=preprod` dans l'environnement de déploiement puis exécuter la migration explicitement avec les deux variables d'autorisation pour une seule commande contrôlée. Ne pas les mettre dans un fichier Compose permanent. Redémarrer PHP et le worker avec le même environnement, vérifier les healthchecks et tests. Commandes console dans le conteneur PHP héritent de `APP_ENV`; ne pas forcer `--env=prod` sur le worker.

Pour désactiver rapidement, fermer l'accès externe, remettre `YOOWII_APP_ENV=prod`, redéployer les anciens conteneurs ou les images précédentes et redémarrer aussi les workers ; conserver tous les volumes. Si une restauration est nécessaire, restaurer base et médias cohérents après vérification, sans effacer de volume. Les tables CMS conservées ne sont pas découvertes par la configuration `prod`.

Le bail fournisseur normalise maintenant les dates écrites dans le fuseau applicatif, cohérent avec la relecture des champs MySQL DATETIME ; les scénarios concernés réussissent aussi en `Europe/Paris` sur MySQL isolé. Les fuseaux des instances doivent rester cohérents, notamment pour les anciens DATETIME sans fuseau. Les essais avec Redis indisponible ne démontrent pas le fonctionnement de son cache partagé.


## Recadrage et import média

La route de recadrage exige les deux rôles CMS et conserve le contrôle CSRF du plugin. Un contrôle Yoowii vérifie les données base64, la taille maximale de 5 Mio, les signatures et MIME réels JPEG, PNG ou WebP avant l'écriture ; SVG et formats non autorisés sont refusés. Les essais HTTP locaux ont confirmé la création d'un PNG et le refus des utilisateurs non autorisés, des jetons manquants ou invalides et d'un SVG, avec comptage avant/après des médias. La persistance du volume après recréation reste à vérifier.

L'import par URL traite les images validées et les réponses oEmbed non image avec un transport réseau borné, puis un gestionnaire adapté évite l'ouverture directe par `exif_imagetype`. Les requêtes secondaires oEmbed utilisent le même contrôle réseau ; le HTML est assaini avant l'aperçu. Les tests réseau sont simulés et les fournisseurs réels restent à recetter. La publication via GET reste interdite ; les pages utilisent désormais un parcours POST avec CSRF. Les blocs natifs connus sont partiellement assainis, mais les blocs personnalisés et le HTML oEmbed restent hors couverture et doivent être sécurisés. **Ne pas utiliser ces résultats comme autorisation d'activation globale.**


## Publication des pages depuis le builder

Le formulaire de page expose désormais un canal obligatoire. Dans le builder d'une page liée à un canal actif, la confirmation Publier transmet en POST les locales sélectionnées autorisées pour ce canal, avec un jeton CSRF propre à la page et à l'opération. Le contrôleur exige les rôles administration et CMS, vérifie la ressource, le canal et les locales, puis appelle `PublishDrafts` : les brouillons, positions et états de prévisualisation sont copiés vers les champs publiés et les blocs marqués supprimés sont retirés. Dépublier change l'état natif global de la page en `unpublished`, pour toutes ses locales, sans effacer `published_data`. Un GET de publication reste refusé. Les pages existantes sans canal doivent être modifiées pour en choisir un ; les autres types de ressources ne sont pas pris en charge par cette route.

Sur MySQL synthétique isolé, le test HTTP crée une page par le formulaire natif, ajoute et modifie des blocs, vérifie l'aperçu, publie, contrôle le rendu public et les données, modifie le brouillon, republie puis dépublie. Il couvre les refus GET, CSRF absent ou invalide, rôles, ressource, canal et locale. Un test Chromium séparé exerce les clics sur le script réel et vérifie les formulaires POST ; ce n'est pas un test navigateur de bout en bout contre le serveur HTTP. La base du test utilise une transaction et une connexion de lecture isolée pour les requêtes avec un noyau HTTP neuf. Les contrôles XSS restent partiels (notamment oEmbed et blocs personnalisés), l'import URL reste bloqué et aucune activation VPS n'est autorisée par ces résultats.
