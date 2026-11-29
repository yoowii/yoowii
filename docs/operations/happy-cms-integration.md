# Happy CMS : état de l'intégration

## Statut et périmètre

Au 29 novembre 2026, le socle est un **POC isolé**, pas une intégration prête pour la préproduction. Les bundles, les routes, les mappings et la migration CMS ne sont chargés que sous `APP_ENV=happy_poc`. Ne pas utiliser cet environnement sur une instance accessible publiquement ou contenant des données réelles. La homepage Sylius existante reste le seul comportement actif et constitue le fallback ; aucun mécanisme d'activation de homepage CMS n'est livré.

Le commit POC `55aea916` est déjà présent en tête de `origin/chore/upgrade-sylius-2-3` et de `origin/fix/happy-cms-security`. Il apparaît donc déjà dans la PR Sylius #60. Une PR basée sur cette branche ne montrera que les commits postérieurs au POC. Ne pas réécrire les branches existantes : coordonner la séparation des lots avec les responsables de #60 avant toute revue ou fusion.

## Architecture et dépendances

Le lock contient Happy CMS 2.3.5, Easy CRUD 2.3.3, ZipStream 3.2.2 et Sylius 2.3.3. La version cible est PHP 8.4 / Symfony 7.4. Le POC ajoute ses entités, dépôts, classes admin et protections dans `src/Yoowii/HappyCms`, ses configurations dans `config/packages/happy_poc`, `config/routes/happy_poc` et `config/services_happy_poc.yaml`, ainsi que les dépendances et assets déclarés dans Composer, Yarn, `package.json` et `assets/controllers.json`. Voir `git show --stat 55aea916` et les rapports conservés dans `docs/poc/happy-cms-2-3/`.

Les routes générées incluent l'admin et les routes du plugin ; la route builder accepte GET et POST. Les routes ne sont pas disponibles dans les environnements classiques. Le firewall admin et son contrôle d'accès Sylius restent applicables aux chemins admin ; les permissions propres au plugin et toutes les opérations Live restent à auditer. Le rôle builder est accordé au super-admin dans le POC. Un firewall spécifique associe la prévisualisation POC à la session admin ; cela ne suffit pas à sécuriser les autres routes.

`PublicationGuardSubscriber` refuse la requête builder avec `publish=1` avant le contrôleur, y compris en GET ; il ne garantit pas le blocage de toutes les autres voies de publication. Aucune affirmation de correction des tickets #61 à #65 n'est justifiée. Les templates natifs utilisent notamment du HTML brut : ne pas rendre de WYSIWYG non fiable sur le storefront. Ne pas exposer les opérations éditoriales avant validation des tickets #62 et #64. Les réponses POC reçoivent `noindex` et `no-store`, qui ne remplacent pas l'isolation réseau.

## Migrations et données

La migration `HappyCmsPocMigrations\Version20261128225141` est découverte uniquement en `happy_poc`. Elle exige un nom de base de test et refuse tout autre environnement ; sa descente est volontairement irréversible. Elle crée des tables `sylius_happy_cms__*` avec des références aux canaux Sylius. Ce n'est pas une migration de préproduction : l'ordre par rapport aux migrations Sylius et PayPal, les collisions et la migration d'une base existante restent à valider. Aucun démarrage ne doit exécuter automatiquement les migrations.

Le rapport du POC indique une exécution de la migration sur MySQL jetable et une validation de schéma sur une autre base ; ces résultats historiques ne constituent pas une nouvelle recette. Suivre `docs/poc/happy-cms-2-3/installation.md` uniquement sur une base explicitement isolée, après vérification de sa connexion. Ne jamais exécuter cette procédure sur une base partagée.

Avant tout déploiement futur : préparer et tester une migration adaptée, confirmer l'ordre des migrations et l'état de la base, réaliser une sauvegarde cohérente de la base et des médias, tester sa restauration sur une instance isolée et conserver l'ancien artefact applicatif. En cas de retour arrière, arrêter les écritures, restaurer ensemble base et médias depuis les sauvegardes validées et redéployer l'ancien artefact ; une migration `down` destructive n'est pas disponible. Ces opérations exigent une procédure adaptée à l'environnement et ne sont pas exécutées ici.

## Médias et assets

Le POC configure Flysystem avec `YOOWII_HAPPY_CMS_MEDIA_DIR` pour un stockage public. Il déclare JPEG, PNG et WebP, 5 Mio maximum, sans SVG ; la vérification effective du contenu et des contrôles d'accès reste ouverte (#65). Aucun fichier privé ou pièce jointe client ne doit être placé dans ce stockage.

Pour un futur VPS, définir par environnement un volume persistant distinct de l'image, monté explicitement sur le chemin public CMS, accessible en écriture par l'UID PHP et conservé lors des déploiements. Utiliser un stockage séparé, non servi publiquement, pour les fichiers privés. Prévoir une sauvegarde et un test de restauration coordonnés avec la base. Aucun volume VPS ou préproduction n'est créé ou modifié par ce POC.

Les déclarations Stimulus et dépendances JavaScript du POC sont présentes ; le build historique est documenté dans le rapport POC. La compilation Encore et la livraison des assets admin/storefront doivent être revérifiées sur l'artefact final, ainsi que les Twig Hooks et les locales et canaux réels.

## Futurs contenus

Homepage, hero, bannières, lames produits et catégories, services, réassurance, FAQ, pages légales, aide graphique et devis restent à concevoir. Pour chaque futur bloc, définir ses données et sa validation côté serveur, enregistrer le type selon les points d'extension du plugin effectivement installés, fournir un template Twig avec échappement par défaut, intégrer les classes au thème Tailwind/daisyUI et couvrir rendu, permissions et URLs par des tests. Les APIs exactes d'enregistrement restent à vérifier avant implémentation. Aucun HTML WYSIWYG non fiable, script ni URL non contrôlée ne doit être publié. La homepage actuelle, son header, son méga-menu et son footer restent inchangés.

## Vérifications du 29 novembre 2026

- Les tests unitaires CMS existants passent dans l'image locale `yoowii-sylius23:local`, PHP 8.4.28, sans réseau, avec le `vendor` du POC monté en lecture seule : 3 tests, 5 assertions. Ils ne remplacent pas les tests HTTP et de sécurité.
- Le lint du conteneur `dev` passe avec un DSN Redis fictif. Les tentatives `prod` et `happy_poc` rencontrent un contrôle de migration Sylius nécessitant une base ; elles ne sont pas validées. La route builder et la homepage Sylius ont été inspectées.
- `composer install` sur l'hôte échoue : extension PHP GD absente et accès réseau indisponible. `composer audit --locked` échoue faute d'accès Packagist ; aucun résultat d'audit courant n'est disponible.
- Non exécutés ici : installation Composer complète en PHP 8.4, audit en ligne, warmup prod, builds Docker et Encore, suite PHPUnit complète, PHPStan niveau 9, ECS, migrations MySQL isolées, tests HTTP anonymes et authentifiés, parcours CMS, non-régression commerce, vérification des uploads et rendu hostile. Les paiements sandbox restent différés. Aucun appel fournisseur ou paiement réel n'a été réalisé.

## Conditions avant préproduction

1. Régler la présence du POC dans #60 et choisir la base de PR ; conserver les branches et leurs historiques.
2. Finaliser l'intégration et la migration hors POC, sans activer de route CMS publique ou d'écriture éditoriale exposée ; valider les builds, tests et audit listés ci-dessus sur des services jetables.
3. Traiter et tester #61 à #65, puis la recette progressive #66. Limiter l'accès au personnel autorisé et isoler le builder du réseau public tant que les opérations ne sont pas validées.
4. Documenter les variables, volumes, sauvegardes, restauration, permissions, locales, canaux et artefacts de l'environnement cible ; répéter la procédure sur une copie isolée avant toute opération réelle.
5. N'activer les contenus et un éventuel remplacement de homepage qu'après validation de sécurité, revue éditoriale et tests de fallback. Aucun changement de préproduction, migration ou déploiement n'est autorisé par ce document.

La branche `fix/happy-cms-security` pourra reprendre les commits d'intégration par fusion non destructive une fois ceux-ci validés, puis porter les corrections et tests #61 à #65. La publication et la PR demandent une autorisation explicite distincte.
