# Lot 1 — Sylius 2.2 et sécurité Stripe

État : validation locale partielle, pas de déploiement. Base : `origin/preprod` 68a4f6ff ; branche `chore/upgrade-sylius-2-2-security`. PHP 8.3, Symfony 7.4, aucun Happy CMS. Les contraintes de Sylius et Stripe sont bornées aux séries 2.2 et 2.0 respectivement.

## Composer

Le lock initial présentait 72 avis sur 24 paquets selon `composer audit` au moment du contrôle. Une résolution de diagnostic sans blocage sécurité ne proposait que Sylius, Stripe et ORM, mais conservait les autres versions signalées. La résolution retenue conserve le blocage de sécurité. Les versions corrigées ne prouvent pas que chaque avis était exploitable dans Yoowii. `phpseclib` a été actualisé séparément pour corriger l'avis résiduel PKSA-h7cz-q7zq-mdkt. L'audit final ne signale aucun avis de vulnérabilité, mais retourne un code non nul pour six paquets abandonnés.

| Paquet | Avant | Après | Justification |
|---|---|---|---|
| `doctrine/orm` | 3.6.8 | 3.6.9 | Sylius 2.2.13 exclut ORM 3.6.8. |
| `flux-se/sylius-stripe-plugin` | v2.0.2 | v2.0.3 | GHSA-prw9-cw2r-f8rc ; correctif minimal de la branche 2.0. |
| `paragonie/halite` | v5.1.4 | v5.2.0 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `phpseclib/phpseclib` | 3.0.57 | 3.0.59 | PKSA-h7cz-q7zq-mdkt ; avis de sécurité résiduel. |
| `sylius/sylius` | v2.2.8 | v2.2.13 | Mise à jour demandée ; correctifs de sécurité Sylius. |
| `sylius/theme-bundle` | v2.5.0 | v2.5.1 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/config` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/doctrine-bridge` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/expression-language` | v7.4.14 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/filesystem` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/framework-bundle` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/http-client` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/http-foundation` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/http-kernel` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/mailer` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/mime` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/routing` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/security-core` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/security-http` | v7.4.17 | v7.4.24 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/serializer` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/ux-icons` | v2.36.1 | v2.36.3 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/ux-live-component` | v2.36.0 | v2.36.3 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/validator` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `symfony/yaml` | v7.4.17 | v7.4.25 | Version initiale signalée par Composer ; correctif retenu par la résolution. |
| `twig/twig` | v3.28.0 | v3.31.1 | Version initiale signalée par Composer ; correctif retenu par la résolution. |

Composer a également actualisé les métadonnées de `doctrine/common` à version 3.5.0 inchangée. Aucun paquet ajouté ou supprimé. Les versions PayPal, Mollie et Adyen restent inchangées. Les montées sélectionnées sont celles de Composer avec `-W -m` et sa politique de sécurité ; elles ne sont pas toutes nécessairement les plus petites versions corrigées possibles.

## Stripe et sécurité opérationnelle

[GHSA-prw9-cw2r-f8rc](https://github.com/Sylius/StripePlugin/security/advisories/GHSA-prw9-cw2r-f8rc) concerne Stripe 2.0.2 lorsqu'une méthode Stripe possède des secrets webhook configurés : une signature invalide pouvait faire écrire ces secrets dans les journaux. Le plugin est présent et activé dans le projet ; l'existence d'une méthode active et de secrets en préproduction ou production n'a pas été vérifiée. Si elle existe, considérer les journaux et leurs copies, agrégateurs et sauvegardes comme potentiellement sensibles. Faire examiner les accès et la rétention par les personnes habilitées ; l'avis recommande la rotation des secrets si les journaux ont été lisibles au-delà des administrateurs des moyens de paiement. Aucune inspection des valeurs, rotation ou modification de production effectuée.

Le test `StripeWebhookSignatureTest` utilise uniquement un secret fictif : signature incorrecte rejetée avec HTTP 400 au niveau du provider et sans fuite dans la chaîne d'exceptions ; signature synthétique correcte acceptée par le resolver. Il ne vérifie ni une livraison HTTP complète ni l'idempotence, la persistance ou le traitement distant des événements.

## Vérifications

- Installation complète Composer en conteneur PHP 8.3.33 : réussie, scripts `cache:clear` et `assets:install` inclus, paramètres synthétiques.
- Symfony dev `about`, prod `cache:warmup`, routes homepage et catégorie : réussis.
- PHPUnit final : 301 tests, 1 089 assertions, 10 dépréciations, aucun échec. La suite contient des tests de menu, routes, configurations Print et client fournisseur simulé ; ils ne remplacent pas des parcours navigateur complets.
- PHPStan niveau 9 : réussi. ECS : réussi en PHP 8.3 hôte avec extension FTP. Dans l'image Docker locale utilisée pour les tests, l'extension FTP est absente : ECS détecte alors un écart préexistant sur `FTP_BINARY`. Vérifier cette extension dans l'image de déploiement ; aucun code métier n'a été changé.
- Yarn install `--frozen-lockfile` et compilation Encore production : réussis ; assets générés non conservés.
- Doctrine : mapping valide et `schema:update --dump-sql` sans différence sur une base MySQL jetable créée à partir des métadonnées du nouveau code. Ce test ne compare pas un schéma existant de préproduction. Aucun fichier de migration Sylius ajouté ou modifié dans les deux installations comparées ; migrations télémetrie déjà présentes. Les 83 migrations affichées dans la base vierge ne sont pas une liste de migrations nouvellement requises. Aucune migration exécutée.
- `composer audit --locked` : aucun avis de sécurité, six dépendances abandonnées ; code de retour non nul du fait de ces abandons.
- Non couverts : parcours bout en bout panier/checkout, paiements sandbox des quatre prestataires, webhook HTTP complet et navigation visuelle. Aucune conclusion de non-régression complète ni autorisation de déploiement ne peut en être déduite.

## Validation et retour arrière

Avant mise en service : comparer le schéma sur une copie isolée représentative et examiner le statut des migrations sans marquer ni appliquer de version ; tester les quatre prestataires et leurs webhooks en sandbox, remboursements et rejouabilité, panier et checkout, ainsi que les configurateurs avec doubles fournisseurs. Effectuer aussi la revue des logs Stripe décrite ci-dessus.

Préparer une sauvegarde vérifiée de base et de fichiers, un exercice de restauration isolé, et conserver les images et configurations antérieures. En cas de retour arrière, redéployer le commit et l'image validés précédents selon la procédure d'exploitation ; un retour à 2.2.8 réintroduit les vulnérabilités corrigées. Si une migration de données est finalement exécutée, analyser sa compatibilité descendante et les écritures intervenues avant toute restauration : ne pas effacer ou restaurer automatiquement une base active. Aucun volume ni donnée n'a été supprimé par ce lot.

## Complément de validation — scénarios isolés

Les scénarios suivants ont utilisé un serveur MySQL jetable et une base synthétique dédiée, avec transport mail nul. Sauf pour le cas Iconify indiqué ci-dessous, le réseau Docker était interne : aucun fournisseur ni prestataire de paiement ne pouvait être contacté. Les scénarios Behat Sylius utilisent leurs propres données et ne constituent pas des validations des plugins de paiement.

| Périmètre | Statut | Résultat et limites |
|---|---|---|
| Produit classique, panier et quantité | Validé automatiquement | Ajout : 5 scénarios ; mise à jour et accès à l'adressage : 1 scénario ; suppression : 6 scénarios. |
| Livraison | Validé automatiquement | Affichage des frais selon nécessité : 6 scénarios synthétiques. |
| Taxes, promotion et totaux | Validé automatiquement | 8 scénarios couvrent des taxes et remises sur articles ; non exhaustif pour toutes les configurations fiscales Yoowii. |
| Checkout et commande | Validé automatiquement, paiement hors ligne uniquement | Sélection du moyen de paiement : 4 scénarios ; confirmation après retour dans le checkout : 3 scénarios avec paiement hors ligne. Aucun paiement en ligne réel ou sandbox validé. |
| Devis Print | Validé automatiquement au niveau contrôleur isolé | `AddPrintQuoteToCartTest` injecte un devis fictif, vérifie le prix et snapshot serveur et la consommation du devis. Les modificateurs de quantité et de panier Sylius sont réels ; le processeur de commande, le stockage et le fournisseur sont simulés. Aucun parcours navigateur Prescript complet n'est démontré. |
| Catégories, navigation, produit classique | Validé automatiquement | 7 scénarios de liste par taxon, 2 de visibilité des taxons et 2 de fiche produit Sylius. Les tests existants du méga-menu ont été validés dans la suite PHPUnit précédente ; l'affichage mobile et la fiche Prescript restent à valider visuellement. |
| Historique du compte | Validé automatiquement sous condition | 2 scénarios réussissent avec accès à Iconify. Sans accès réseau et avec cache vide, le scénario UI renvoie 500 en appelant `api.iconify.design`. Le même comportement est reproduit sur une copie isolée de preprod Sylius 2.2.8 ; c'est un risque préexistant de disponibilité, pas une régression démontrée de cette mise à jour. |
| Stripe, signature invalide | Validé automatiquement avec doubles | Deux requêtes HTTP successives à la route Sylius via le vrai contrôleur et le provider Stripe réel répondent 400 ; le secret fictif est absent de la réponse et des enregistrements du canal de log HTTP. Les autres dépendances du contrôleur sont simulées car le fournisseur factice Behat prend priorité dans le conteneur `test`. |
| Stripe, signature valide | Validé automatiquement au niveau resolver | Signature synthétique correcte acceptée ; pas de traitement d'événement complet. |
| Stripe, callback valide répété | Non testable dans ce dispositif | La répétition testée concerne uniquement une signature invalide. La persistance, l'idempotence d'un événement valide et les interactions avec Stripe restent à tester avec doubles adaptés ou sandbox dédiée. |
| Stripe, PayPal, Mollie, Adyen | Non validé fonctionnellement | Routes chargées et configurations de fichiers examinées sans secrets. Aucun scénario succès, échec, annulation ou webhook complet des quatre prestataires en sandbox. Les versions de PayPal, Mollie et Adyen n'ont pas changé ; Sylius a changé. |
| Tests PayPal du fournisseur | Non testable avec les fichiers distribués | Tentative de 4 tests fonctionnels : 4 erreurs avant assertion, car le paquet installé ne contient pas `tests/DataFixtures/ORM/resources/shop.yaml`. Cela ne démontre ni succès ni défaut fonctionnel PayPal ; utiliser le banc de test complet du plugin ou une sandbox isolée. |
| Copie de schéma existant | Non testable dans cet environnement | Aucune copie représentative et explicitement anonymisée identifiée. La comparaison d'une base vide avec les métadonnées ne couvre pas la migration d'une base existante. |
| Extension FTP de l'image | Anomalie préexistante, bloquante si transfert FTP activé | L'image GHCR locale `ghcr.io/yoowii/yoowii-php:sha-a4972eaba9e4a40f9e1feb4bd32f34dc4d7480c7` contient PHP 8.3, GD, EXIF et Redis mais pas FTP. L'image locale n'est pas une preuve de l'image actuellement déployée. Le transfert Print appelle `ftp_connect` s'il est activé ; les valeurs par défaut versionnées le désactivent, sans préjuger de la configuration d'exploitation. Vérifier l'image effectivement retenue et le paramètre d'activation avant déploiement ; si actif, fournir et tester l'extension avant d'activer le transfert. |

Routes vérifiées : Stripe `/payment-methods/{code}` et `/payment-requests/{hash}`, notification Adyen `/payment/adyen/{paymentMethodCode}/notifications`, Mollie `/{_locale}/update-payment`, remboursement PayPal `/paypal-webhook/api/`. Leur présence ne prouve ni leur authentification ni leur idempotence en conditions réelles.

### Opérations humaines distinctes

Un responsable autorisé doit vérifier, sans exposer les valeurs : si des méthodes Stripe possèdent des secrets webhook ; l'accès historique et la rétention des logs, agrégateurs et sauvegardes ; puis décider de la rotation selon l'avis de sécurité. Aucune vérification de secrets de production, rotation ou modification de configuration n'a été effectuée.

Avant toute mise en service, les points non testables ci-dessus restent obligatoires : banque de tests ou sandboxes de paiement dédiées, callbacks valides répétés, parcours Print complet, comparaison de schéma sur copie anonymisée, et décision sur disponibilité Iconify et extension FTP. Les résultats locaux permettent une revue en brouillon ; la fusion reste conditionnée à la checklist ci-dessous, sans déclarer la version prête pour la production.

## Classement des points ouverts

- **Avant PR :** aucun blocage identifié après revue des fichiers et tests ciblés. Les notifications Stripe invalides sont testées avec le vrai provider et le contrôleur, dont les autres dépendances sont remplacées pour contourner le provider factice de Behat ; le succès complet n'est pas démontré.
- **Avant fusion :** valider les parcours des quatre prestataires et les callbacks, y compris le rejeu d'un événement Stripe valide ; résoudre tout défaut de compatibilité observé. Comparer le schéma avec une copie représentative anonymisée et examiner les migrations. La fusion est bloquée par la checklist ci-dessous tant que ces validations restent ouvertes.
- **Avant production :** inspecter l'image exacte retenue et le paramètre FTP effectif ; vérifier sauvegardes et restauration ; examiner l'exposition historique des logs Stripe et décider d'une rotation avec les personnes habilitées. Valider le parcours Print et les configurateurs en environnement sûr.
- **Anomalie préexistante indépendante :** compte client HTTP 500 lorsque la résolution Iconify échoue avec un cache vide, reproduit sur 2.2.8. Proposer séparément des icônes locales ou un mécanisme de repli, et vérifier l'affichage avec et sans réseau ; aucune correction dans cette branche. FTP absent dans une ancienne image GHCR locale : conditionnellement bloquant si le transfert est activé, indépendamment de la mise à jour Sylius.

Le workflow de build prépare l'image `ghcr.io/yoowii/yoowii-php:sha-<commit>` depuis `docker/preprod/php.Dockerfile`. Une consultation en lecture seule du manifeste pour le SHA `68a4f6ffba36909e1a63fb675dc2a99e11b22449` a été refusée par GHCR (non autorisé) ; le SHA réellement déployé et ses extensions n'ont pas pu être déterminés. Aucun secret ni accès à l'environnement déployé n'a été utilisé. La valeur versionnée de `YOOWII_REALISAPRINT_FTP_ENABLED` est `0`, avec une valeur par défaut `0` dans Compose ; la valeur effective n'est pas connue.

## Description de PR proposée — brouillon

**Titre :** `chore: mise à jour corrective Sylius 2.2.13 et sécurité Stripe`

Sylius passe de 2.2.8 à 2.2.13 et le plugin Stripe de 2.0.2 à 2.0.3, corrigeant notamment la divulgation possible des secrets webhook dans les logs. Les dépendances associées signalées par Composer sont corrigées ; PHP reste en 8.3 et Symfony en 7.4. PayPal, Mollie et Adyen ne changent pas de version. Aucun code de configurateur ni migration ne change.

La validation locale comprend l'installation Composer complète, 301 tests PHPUnit précédemment réussis, PHPStan niveau 9, ECS avec extension FTP, la compilation des assets, le warmup prod et 46 scénarios Behat synthétiques (panier, taxes, promotions, livraison, checkout hors ligne, taxons et compte). Les tests ciblés vérifient aussi le snapshot d'un devis Print simulé et le rejet HTTP de signatures Stripe invalides. Ces tests ne valident pas les paiements en sandbox.

Points non couverts : scénarios de paiement et callbacks complets des quatre prestataires, rejeu d'un événement Stripe valide, parcours navigateur Prescript complet et comparaison de schéma avec une copie anonymisée. Les 4 tests fonctionnels PayPal du paquet distribué échouent avant assertion car leurs fixtures manquent. Iconify hors ligne et l'absence éventuelle d'FTP sont des risques préexistants documentés.

**Checklist bloquant la fusion :**

- [ ] Vérifier en sandbox dédiée Stripe, PayPal, Mollie et Adyen : succès, échec, annulation, callbacks et remboursements applicables.
- [ ] Tester le rejeu d'un événement Stripe valide et son idempotence ; vérifier le parcours Print avec fournisseur simulé.
- [ ] Comparer le schéma et le statut des migrations sur une copie représentative anonymisée, sans toucher à la source.
- [ ] Confirmer l'image GHCR de destination et `ext-ftp` selon la configuration effective ; décider du traitement du risque Iconify et confirmer la disponibilité des icônes.
- [ ] Faire examiner les accès et rétentions des logs Stripe et décider d'une rotation des secrets si nécessaire, sans en exposer les valeurs.
- [ ] Vérifier les sauvegardes et exercer une restauration isolée ; faire approuver les résultats par les responsables.

**Rollback :** conserver l'image et la configuration antérieures, revenir au commit et à l'image précédents selon la procédure d'exploitation, après contrôle de compatibilité des données. Une restauration de base n'est pas automatique et doit tenir compte des écritures intervenues ; le retour à 2.2.8 réintroduit les vulnérabilités corrigées.
