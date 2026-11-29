# Happy CMS : état de l'intégration

## Statut et périmètre

Au 29 novembre 2026, le socle est réservé aux essais isolés et n’est pas prêt pour la préproduction. Les bundles, les routes, les mappings et la migration CMS ne sont chargés que sous `APP_ENV=happy_poc` ou `APP_ENV=happy_integration`. Ne pas utiliser cet environnement sur une instance accessible publiquement ou contenant des données réelles. La homepage Sylius existante reste le seul comportement actif et constitue le fallback ; aucun mécanisme d'activation de homepage CMS n'est livré.

Le commit POC `55aea916` est présent dans les branches distantes Sylius et sécurité. La branche locale `prepare/sylius-2-3-without-happy` ajoute sa réversion `307331b` ; son arbre est identique au commit Sylius `103d597`. La branche CMS fusionne cette réversion et la réapplique, sans réécrire les historiques. La séparation ne sera effective sur GitHub qu’après les pushs autorisés et la mise à jour de la base de la PR CMS.

## Architecture et dépendances

Le lock contient Happy CMS 2.3.5, Easy CRUD 2.3.3, ZipStream 3.2.2 et Sylius 2.3.3. La version cible est PHP 8.4 / Symfony 7.4. Le POC ajoute ses entités, dépôts, classes admin et protections dans `src/Yoowii/HappyCms`, ses configurations dans `config/packages/happy_poc`, `config/routes/happy_poc` et `config/services_happy_poc.yaml`, ainsi que les dépendances et assets déclarés dans Composer, Yarn, `package.json` et `assets/controllers.json`. Voir `git show --stat 55aea916` et les rapports conservés dans `docs/poc/happy-cms-2-3/`.

Les routes générées incluent l'admin et les routes du plugin ; la route builder accepte GET et POST. Les routes ne sont pas disponibles dans les environnements classiques. Le firewall admin et son contrôle d'accès Sylius restent applicables aux chemins admin ; les permissions propres au plugin et toutes les opérations Live restent à auditer. Le rôle builder est accordé au super-admin dans le POC. Un firewall spécifique associe la prévisualisation POC à la session admin ; cela ne suffit pas à sécuriser les autres routes.

`PublicationGuardSubscriber` refuse la requête builder avec `publish=1` avant le contrôleur, y compris en GET ; il ne garantit pas le blocage de toutes les autres voies de publication. Aucune affirmation de correction des tickets #61 à #65 n'est justifiée. Les templates natifs utilisent notamment du HTML brut : ne pas rendre de WYSIWYG non fiable sur le storefront. Ne pas exposer les opérations éditoriales avant validation des tickets #62 et #64. Les réponses POC reçoivent `noindex` et `no-store`, qui ne remplacent pas l'isolation réseau.

## Migrations et données

La migration `HappyCmsPocMigrations\Version20261128225141` est découverte uniquement en `happy_poc` et `happy_integration`. Elle exige un nom de base de test et refuse tout autre environnement ; sa descente est volontairement irréversible. Elle crée des tables `sylius_happy_cms__*` avec des références aux canaux Sylius. Ce n'est pas une migration de préproduction : l'ordre par rapport aux migrations Sylius et PayPal, les collisions et la migration d'une base existante restent à valider. Aucun démarrage ne doit exécuter automatiquement les migrations.

Le 29 novembre 2026, un schéma Sylius a été créé en `dev` sur MySQL 8.4 jetable, sans port publié ni réseau externe ; la migration CMS a ensuite été exécutée en `happy_integration` sur `sylius_test`. Dix-huit tables CMS et la version de migration ont été constatées, et le mapping Doctrine a été validé sans contrôle de synchronisation du schéma. Ceci ne teste ni une migration complète depuis une base existante ni la procédure de préproduction. Suivre `docs/poc/happy-cms-2-3/installation.md` uniquement sur une base explicitement isolée, après vérification de sa connexion. Ne jamais exécuter cette procédure sur une base partagée.

Avant tout déploiement futur : préparer et tester une migration adaptée, confirmer l'ordre des migrations et l'état de la base, réaliser une sauvegarde cohérente de la base et des médias, tester sa restauration sur une instance isolée et conserver l'ancien artefact applicatif. En cas de retour arrière, arrêter les écritures, restaurer ensemble base et médias depuis les sauvegardes validées et redéployer l'ancien artefact ; une migration `down` destructive n'est pas disponible. Ces opérations exigent une procédure adaptée à l'environnement et ne sont pas exécutées ici.

## Médias et assets

Le POC configure Flysystem avec `YOOWII_HAPPY_CMS_MEDIA_DIR` pour un stockage public. Il déclare JPEG, PNG et WebP, 5 Mio maximum, sans SVG ; la vérification effective du contenu et des contrôles d'accès reste ouverte (#65). Aucun fichier privé ou pièce jointe client ne doit être placé dans ce stockage.

Pour un futur VPS, définir par environnement un volume persistant distinct de l'image, monté explicitement sur le chemin public CMS, accessible en écriture par l'UID PHP et conservé lors des déploiements. Utiliser un stockage séparé, non servi publiquement, pour les fichiers privés. Prévoir une sauvegarde et un test de restauration coordonnés avec la base. Aucun volume VPS ou préproduction n'est créé ou modifié par ce POC.

Les déclarations Stimulus et dépendances JavaScript du POC sont présentes ; le build historique est documenté dans le rapport POC. La compilation Encore et la livraison des assets admin/storefront doivent être revérifiées sur l'artefact final, ainsi que les Twig Hooks et les locales et canaux réels.

## Futurs contenus

Homepage, hero, bannières, lames produits et catégories, services, réassurance, FAQ, pages légales, aide graphique et devis restent à concevoir. Pour chaque futur bloc, définir ses données et sa validation côté serveur, enregistrer le type selon les points d'extension du plugin effectivement installés, fournir un template Twig avec échappement par défaut, intégrer les classes au thème Tailwind/daisyUI et couvrir rendu, permissions et URLs par des tests. Les APIs exactes d'enregistrement restent à vérifier avant implémentation. Aucun HTML WYSIWYG non fiable, script ni URL non contrôlée ne doit être publié. La homepage actuelle, son header, son méga-menu et son footer restent inchangés.

## Vérifications du 29 novembre 2026

- Composer install sous PHP 8.4.28, sans scripts : réussi. Audit en ligne : aucune vulnérabilité signalée, mais sortie en erreur pour six paquets abandonnés.
- PHPUnit complet : 306 tests, 1 117 assertions, 12 dépréciations ; après ajout du test POST, les cinq tests ciblés CMS et rôle passent (10 assertions). PHPStan niveau 9 et ECS : réussis.
- Build Encore de production : réussi avec les dépendances JavaScript du POC montées en lecture seule. Builds locaux des images PHP de développement, PHP et Nginx de préproduction : réussis ; Nginx signale un avertissement sur la valeur par défaut de son argument de build. Le Dockerfile PHP de préproduction copie `public/build` depuis l’étape assets, mais pas le thème recompilé dans `public/themes` ; vérifier ce point avant livraison des assets du thème.
- Cache `dev` et `happy_integration` : warmup réussi ; une première tentative de warmup `prod` sur un cache existant a échoué ; `cache:clear` en `prod` a ensuite réussi et réchauffé un cache propre.
- En `prod`, la route builder est absente. Dans `happy_integration`, le garde-fou est enregistré. La route builder est découverte en `happy_integration` et accepte GET/POST. Des requêtes anonymes locales sur le builder, avec et sans `publish=1`, ont reçu HTTP 302. Cela ne démontre ni les autorisations authentifiées ni l’absence de publication par toutes les voies.
- Migrations : voir ci-dessus. Non exécutés : recette CMS authentifiée, droits détaillés, contrôle hostile des uploads, tests de non-régression HTTP complets catalogue/Print/panier/checkout, validation des migrations Sylius et PayPal sur une base existante, et paiements sandbox. Aucun appel fournisseur ou paiement réel n’a été réalisé.

### Exemple de stockage isolé

Dans un fichier Compose propre à l’environnement d’intégration, déclarer un volume nommé monté sur `/var/yoowii/happy-media` dans le conteneur PHP et définir `YOOWII_HAPPY_CMS_MEDIA_DIR=/var/yoowii/happy-media`. Préparer les permissions pour l’UID/GID réel du processus PHP avant utilisation. Le volume est public : les fichiers privés exigent un volume distinct hors de tout chemin servi. Ne pas monter un volume existant de préproduction pour ces tests.

```yaml
services:
  php:
    environment:
      YOOWII_HAPPY_CMS_MEDIA_DIR: /var/yoowii/happy-media
    volumes:
      - happy_cms_media:/var/yoowii/happy-media
volumes:
  happy_cms_media: {}
```

## Conditions avant préproduction

1. Régler la présence du POC dans #60 et choisir la base de PR ; conserver les branches et leurs historiques.
2. Finaliser l'intégration et la migration hors POC, sans activer de route CMS publique ou d'écriture éditoriale exposée ; valider les builds, tests et audit listés ci-dessus sur des services jetables.
3. Traiter et tester #61 à #65, puis la recette progressive #66. Limiter l'accès au personnel autorisé et isoler le builder du réseau public tant que les opérations ne sont pas validées.
4. Documenter les variables, volumes, sauvegardes, restauration, permissions, locales, canaux et artefacts de l'environnement cible ; répéter la procédure sur une copie isolée avant toute opération réelle.
5. N'activer les contenus et un éventuel remplacement de homepage qu'après validation de sécurité, revue éditoriale et tests de fallback. Aucun changement de préproduction, migration ou déploiement n'est autorisé par ce document.

La branche `fix/happy-cms-security` pourra reprendre les commits d'intégration par fusion non destructive une fois ceux-ci validés, puis porter les corrections et tests #61 à #65. La publication et la PR demandent une autorisation explicite distincte.

## Descriptions de PR préparées

### PR #60 — migration Sylius

> Met à niveau Sylius vers 2.3.3 et adapte les dépendances, assets et outils de test associés. Le commit de réversion retire du diff le POC Happy CMS, qui sera proposé séparément. La base reste `chore/upgrade-php-8-4` tant que #59 n'est pas fusionnée. Les validations de la migration et les limites sont décrites dans `docs/operations/sylius-2-3-upgrade.md`. Le code CMS reste conservé dans son commit original et sa branche d'intégration.

### PR Happy CMS — brouillon

> **feat: intégrer le socle Happy CMS 2.3.5 dans Yoowii**
>
> Introduit le socle technique Happy CMS et un environnement d'intégration isolé, avec les entités, routes, configuration, migration de test, assets, garde-fou du builder et documentation. La homepage Sylius reste active. L'environnement CMS ne doit pas être exposé publiquement ni utilisé avec des données réelles.
>
> La publication et certaines fonctions éditoriales restent désactivées ou non utilisables en sécurité. Le garde-fou bloque `publish=1` sur le builder mais ne couvre pas nécessairement les autres voies. Les correctifs et tests de #61 à #65, puis la recette #66, restent ouverts ; ne pas afficher de WYSIWYG non fiable et ne pas exposer le builder avant leur validation.
>
> **Validation :** Composer et audit, tests PHPUnit, PHPStan 9, ECS, build Encore et test de migration sur MySQL jetable ; consulter les résultats et limites ci-dessus avant revue. Les parcours authentifiés, le contrôle des médias et la non-régression HTTP complète restent à réaliser. Cette PR ne déclenche ni migration partagée ni déploiement.
>
> Références : #58, #61, #62, #63, #64, #65, #66. Base envisagée : branche Sylius après publication de la réversion, puis `preprod` lorsque les lots précédents y seront intégrés.
