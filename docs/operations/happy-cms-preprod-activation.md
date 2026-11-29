# Happy CMS : préparation de la recette en préproduction

**NO-GO : cette branche ne met pas le CMS en service en préproduction.** `prod` et les instances VPS ne changent pas. Les environnements `happy_poc` et `happy_integration` restent réservés à une base isolée. Le contrôle ajouté sur les routes CMS identifiées exige à la fois `ROLE_ADMINISTRATION_ACCESS` et `ROLE_HAPPY_CMS_CONTENT_BUILDER` ; il ne constitue pas un audit exhaustif des routes partagées, des composants Live ou des mutations. Il ne remplace pas les tests HTTP authentifiés. Le garde-fou de publication existant reste en place, sans garantir le blocage des autres voies de changement d'état.

## Décisions à prendre avant activation

- Vérifier un contrôle d'accès indépendant du nom de domaine (VPN, authentification HTTP ou liste IP) sur Plesk/Nginx et tous les points d'entrée, puis tester son contournement. L'état réel du VPS n'a pas été vérifié.
- Inventorier les routes CMS, les points d'entrée Easy CRUD partagés (notamment tri et autocomplétion), les composants Live et les mutations de publication/dépublication. Couvrir anonymes, administrateurs sans rôle et titulaires des deux rôles par des tests HTTP et comparer les données avant/après chaque refus. Auditer aussi les aperçus et les contenus non publiés (#61–#64).
- Créer un environnement Symfony `preprod` explicitement choisi, sans supposer qu'il hérite des configurations `prod` : réappliquer les paramètres de production utiles, notamment Redis ; vérifier routes, firewalls, services, workers et commandes avec `APP_DEBUG=0`. Ne pas activer le routeur CMS dynamique public ni changer la homepage sans revue spécifique.
- Vérifier les limites d'upload, les types réellement contrôlés côté serveur et les chemins de téléchargement ; refuser les SVG non assainis (#65). Le réglage isolé actuel autorise JPEG, PNG et WebP jusqu'à 5 Mio mais ne prouve pas la sécurité de tous les endpoints.

## Base et médias

La migration `HappyCmsPocMigrations\\Version20261128225141` est volontairement limitée aux environnements isolés et à une base de test. Ne pas modifier ses garde-fous ni la découvrir en production. Aucune migration de préproduction n'est fournie ici. Avant d'en créer une nouvelle, inventorier en lecture seule la base réellement utilisée, l'historique Doctrine, les tables CMS, les versions et les clés étrangères Sylius ; tester l'ordre et les collisions sur une copie anonymisée représentative isolée. Ne jamais utiliser `schema:update --force`, ni exécuter automatiquement une migration au build. Aucune migration sur base partagée n'est autorisée dans cette intervention.

`YOOWII_HAPPY_CMS_MEDIA_DIR` configure le stockage Flysystem local dans l'intégration isolée. Avant recette, définir un volume persistant dédié, distinct des fichiers Print privés, monté au même chemin pour PHP et les workers concernés, avec droits d'écriture adaptés ; vérifier l'accès HTTP, les restrictions et la persistance après recréation des conteneurs. Sauvegarder les médias avec la base. Les chemins et volumes de `yoowii/infra-deploy` doivent être vérifiés dans une PR séparée avant utilisation.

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
