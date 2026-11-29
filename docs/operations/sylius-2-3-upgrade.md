# Lot 3 — Sylius 2.3

Branche basée sur `chore/upgrade-php-8-4` à `5fec339` (PR 59), et non directement sur `preprod`. Elle ne doit être proposée vers `preprod` qu'après intégration de sa base ou adaptation de la cible. PHP reste en 8.4, Symfony en 7.4 ; aucun Happy CMS n'est installé.

## Dépendances et adaptations

| Paquet | Avant | Après | Motif |
|---|---|---|---|
| Sylius | 2.2.13 | 2.3.3 | Dernier correctif stable 2.3 observé ; [guide officiel](https://github.com/Sylius/Sylius/blob/2.3/UPGRADE-2.3.md). |
| PayPal | 2.0.11 | 2.2.0 | La version initiale exige le bundle de migrations `^0.2`, incompatible avec Sylius 2.3. |
| Stripe | 2.0.3 | 2.1.1 | 2.0.3 a produit une erreur fatale au démarrage : sa signature `RequestConfiguration` n'est plus compatible avec l'interface de paiement Sylius 2.3. |
| Bundle de migrations extra | 0.2.2 | 0.3.0 | Requis par Sylius 2.3. |
| Twig Hooks / Twig Extra | 0.9.1 | 0.14.3 | Requis par Sylius 2.3. |
| Symfony Dynamic Forms | 0.1.3 | 0.2.0 | Requis par Sylius 2.3. |

Doctrine DBAL reste en 3.10.6, ORM en 3.6.9, FrameworkBundle en 7.4.24, UX Live Component en 2.36.3. Mollie 3.3.3, Adyen 2.0.6, Refund 2.1.0 et Advanced Taxon 1.0.0 sont inchangés. Leur résolution Composer et le démarrage ne prouvent pas tous leurs comportements.

Sylius ne dépend plus de Gaufrette ; Refund 2.1.0 charge encore sa configuration. `knplabs/knp-gaufrette-bundle` est donc déclaré explicitement pour conserver la fonctionnalité. PayPal ne dépend plus de FOSRestBundle mais Yoowii le charge et le configure encore : il est également déclaré explicitement. Les deux paquets restent à leurs versions précédentes. Composer retire le pont proxy-manager, proxy-manager-lts et laminas-code, devenus inutiles dans la résolution. Pas de mise à jour globale ni Symfony 8/DBAL 4. L'audit Composer ne signale aucun avis de sécurité ; six paquets abandonnés restent signalés, avec code de sortie non nul.

Stripe 2.1.1 apporte des changements de configuration et de paiement qui exigent une recette avant activation : restrictions des clés API, webhook et Express Checkout, entre autres. Les entrypoints Stripe shop et admin étaient déjà importés. Aucun moyen de paiement n'a été configuré. [Guide Stripe](https://github.com/Sylius/StripePlugin/blob/2.1/UPGRADE-2.0.md).

## Frontend et compatibilité

Encore passe de 5 à 6 et Babel utilise `@babel/plugin-transform-object-rest-spread` avec sa dépendance explicite. Node 22 utilisé en build satisfait la version minimale du guide. `yarn.lock` et `package-lock.json` ont été actualisés ; le build officiel reste basé sur Yarn. `npm ci --legacy-peer-deps --ignore-scripts` a aussi réussi dans une copie temporaire avec son propre `vendor` ; les avertissements de pairs et le besoin de `--legacy-peer-deps` restent à examiner pour une utilisation npm.

Sylius 2.3 remplace Spotlight par Viewer.js, mais conserve les sélecteurs `spotlight` utilisés par le template de miniature Yoowii ; le contrôleur propre à la galerie Prescript n'est pas modifié. La compilation réussit, mais aucun essai visuel de la galerie ou du configurateur dans un navigateur réel n'a été réalisé. La configuration Behat importe maintenant `suites.php`, le fichier YAML ayant été retiré par Sylius 2.3. `order_by_identifier` était déjà explicitement à `false`. Le projet ne décore pas l'ancien user checker ni les interfaces de réponse de paiement recherchées ; les plugins et leurs callbacks restent à recetter.

## Doctrine et migrations

La comparaison a été faite sur un schéma 2.2 créé à partir des métadonnées dans MySQL jetable, non sur une copie de données réelles. Les migrations MySQL Sylius `Version20260216120000`, `Version20260407120000`, `Version20260616120000` ajoutent les champs de version et de suivi d'utilisation des promotions/coupons. PayPal `Version20260909120000` ajoute la table de suivi des expéditions. Les variantes PostgreSQL correspondantes sont ignorées sur MySQL.

Après ces migrations, Doctrine demandait encore le commentaire de type `datetime_immutable` sur `sylius_promotion_coupon.track_usage_since`. La migration Yoowii `Version20261128150000` aligne ce commentaire pour MySQL/MariaDB, sans modifier la valeur. La configuration du comparateur impose que les migrations Sylius Core précèdent les migrations `DoctrineMigrations` ; sans cette dépendance, l'ordre entre namespaces ne garantit pas que la colonne existe.

Un second schéma 2.2 jetable, avec historique de migrations synthétique marqué comme appliqué, a servi à tester `migrate --dry-run`, puis `migrate` : les quatre migrations fournisseur et la migration Yoowii passent, et `doctrine:schema:validate` réussit. L'aller-retour `down`/`up` de la migration Yoowii a également été testé. Cet historique simulé ne garantit pas l'état d'une base existante. Aucune base partagée ni migration de production n'a été utilisée. Avant déploiement, analyser le plan et le statut réels sur une copie représentative anonymisée ; vérifier le verrouillage et la durée des ALTER TABLE.

## Tests

- Installation Composer complète, `composer validate`, `check-platform-reqs`, démarrage Symfony dev et warmup prod : réussis sous PHP 8.4. Build Docker final avec assets Yarn, vérification des extensions, Redis et worker sur file vide isolée : réussis.
- PHPUnit : 303 tests, 1 110 assertions, aucune erreur, 12 dépréciations. PHPStan niveau 9 et ECS réussis ; syntaxe et style de la migration vérifiés séparément. Les dépréciations concernent notamment Doctrine, Liip Imagine, Mollie, Symfony routing et File ; elles sont à suivre.
- 37 scénarios Behat réussis : panier, retrait, sélection de paiement, checkout hors ligne, catégories, produit, taxons, taxes et promotions. Deux scénarios d'historique client réussissent avec accès à Iconify ; quatre scénarios de protection d'accès administrateur réussissent. Les tests PHPUnit existants couvrent les routes, le méga-menu, les calculateurs et les clients Print simulés. Les tests s'exécutent sur données synthétiques ; le réseau fournisseur est bloqué ou les fournisseurs désactivés.
- Le premier essai Behat échouait avant scénario car `suites.yml` n'existe plus ; après correction de l'import les scénarios ciblés ci-dessus passent. Les premiers démarrages ont aussi révélé les dépendances implicites Gaufrette et Stripe, corrigées comme décrit plus haut. Les paiements Stripe, PayPal, Mollie et Adyen ne sont pas configurés : aucune transaction, sandbox, remboursement ou vérification complète de webhook n'est validée.
- Aucune mesure comparative de performance n'a été effectuée ; aucune absence de dégradation ne peut être affirmée. Aucun test navigateur réel du configurateur, de la galerie Viewer.js, du méga-menu mobile ou du parcours de devis Prescript n'a été effectué. La dépendance Iconify hors réseau reste préexistante et non corrigée.

## Validation et retour arrière

Utiliser une base, des médias et un Redis isolés, un transport mail nul et des fournisseurs désactivés. Sous PHP 8.4 : `composer install`, `composer check-platform-reqs`, `yarn install --frozen-lockfile`, `yarn build:prod`, `make quality` et les scénarios Behat appropriés. Construire les images avec `docker build -f docker/preprod/php.Dockerfile -t yoowii-sylius23-check:local .`. Ne pas utiliser les volumes externes de préproduction. Contrôler les routes et les migrations sur une copie anonymisée avant toute recette.

Avant mise en production : vérifier les sauvegardes de base et fichiers et une restauration isolée ; conserver les images et configurations antérieures. Les migrations modifient la structure de base : un retour à l'application 2.2 doit être étudié avec les schémas et écritures intervenues, et ne doit jamais déclencher automatiquement une suppression de table ou une restauration destructrice. Tester en sandbox les quatre paiements et leurs callbacks/rejeux, les promotions, le Print et l'interface avec des données fictives. Examiner l'impact Stripe 2.1.1 et l'exposition historique éventuelle des logs, sans consulter ou afficher de secrets.

PHP 8.4 et Sylius 2.3 satisfont les prérequis annoncés de Happy CMS 2.3.x ; ni installation ni validation de ce CMS n'a eu lieu ici. Une PR en brouillon peut être examinée après les contrôles ci-dessus, mais ni fusion ni déploiement ne sont autorisés par ce lot.
