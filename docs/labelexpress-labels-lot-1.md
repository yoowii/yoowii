# Label Express : socle étiquettes

Ce premier incrément définit les quatre modes observés (base, avancé, premium et feuilles), une valeur objet pour les dimensions en millimètres et un driver de présentation dédié. Il est basé sur la branche `preprod` et l'issue #80.

Le driver `labelexpress_labels` est enregistré pour le parcours de base décrit ci-dessous. Aucun fournisseur, route ou produit n'est créé par cet incrément.

`LabelExpressLabelOptions` contient les matériaux par mode et les codes des huit formats de feuille relevés le 30 décembre 2026 sur la page française. En particulier, le film holographique `WS_HOLO` est présent en modes avancé, premium et feuilles, et A6 porte le code `1` ; ces valeurs diffèrent de l'ancien exemple WordPress. Ce catalogue est un instantané à vérifier lors de l'intégration fournisseur, pas une garantie de disponibilité.

`LabelDesignDistribution` vérifie que 1 à 50 motifs reçoivent ensemble la quantité totale, sans quantité négative. Une répartition nulle sur un motif n'est pas refusée à ce stade : son acceptation par le fournisseur doit encore être confirmée. Ces validations générales ne constituent pas une configuration complète ni un devis.

`LabelExpressConfigurationValidator` contrôle un sous-ensemble des règles observées sur le formulaire actuel : matériau disponible dans le mode, quantité minimale par matériau, impression blanche, forme et coins, compatibilité du boîtier avec l'application et les supports 24 h, et format de feuille. Les minima observés sont 1 pour les cinq supports standards référencés et 500 pour les autres supports du catalogue ; ils doivent être revérifiés lors du branchement fournisseur. Ce contrôle n'inclut pas encore les finitions, la taille effective de la feuille, les contraintes d'enroulement ou les réponses du fournisseur : il ne suffit pas pour autoriser un achat.

Les validateurs complémentaires `LabelExpressFinishingValidator` et `LabelExpressRollValidator` vérifient les contrôles et les codes relevés sur le site. Ils sont appelés par le constructeur de la demande de base ; les autres combinaisons ne sont pas encore proposées. Les compatibilités fines entre matériau, finition et supports 24 h ainsi que la capacité des feuilles doivent être confirmées avant utilisation pour la vente.

`LabelExpressRetailPriceCalculator` applique `PrintPricingPolicy` à chaque proposition fournisseur normalisée en unités monétaires mineures. Il refuse les montants invalides, les devises mélangées, les doublons, les débordements et l'absence de la quantité demandée. Il ne retourne que la devise, la quantité sélectionnée et les prix de vente. Cette classe ne contacte pas Label Express ; le service de devis de base utilise ses résultats pour construire le snapshot stocké en session et utilisé par le panier.

`LabelExpressLegacyPriceClient` expérimente le contrat de l'ancien endpoint WordPress derrière `LabelExpressSupplierPriceGateway`. Il envoie un formulaire multipart avec un champ `cost[]` par quantité, limite les champs et quantités, désactive les redirections, masque les erreurs techniques et normalise uniquement les montants décimaux positifs pour les quantités demandées. Les tests utilisent des réponses simulées, notamment une réponse fournie issue d'Insomnia. Un appel local Yoowii a réussi ; les champs avancés et la devise EUR supposée en l'absence de devise dans la réponse restent à vérifier. Le storefront appelle le client via le handler Messenger et les identifiants injectés côté serveur, jamais copiés depuis le ZIP.

`LabelExpressBasicQuoteRequestBuilder` prépare les champs du contrat historique pour un sous-ensemble volontairement limité : mode de base, un seul motif, application manuelle et bobine. Il applique les validateurs avant de construire les paramètres, et refuse notamment les matériaux 24 h et les motifs multiples dont le contrat n'est pas encore vérifié. Les quantités de devis sont transmises séparément au client HTTP ; aucun prix ou identifiant n'est issu des paramètres du navigateur. Une configuration de base a été testée en réel ; les autres configurations ne sont pas toutes vérifiées.

## Deux contrats de prix distincts

L'ancien WordPress utilise `POST /en/label/index/webapi` et traite une liste de prix par quantité. Le calculateur public actuel, d'après le code chargé par la page, utilise `POST /fr/product/calculate-price/`, un formulaire `multipart/form-data` avec `X-Requested-With` et un jeton `X-CSRF-Token` associé à la page. Il envoie un `product_id`, un `calculator_type` et une quantité `cost` ; le client lit notamment `success`, `price_netto`, `price_brutto`, `vat_amount` et les paliers `proposals`. Les champs consommés par le navigateur ne suffisent pas à confirmer les types exacts d'une réponse HTTP réelle ni les conditions d'accès serveur. Sources : https://labelexpress.eu/fr/calculateur-d-etiquettes.html et https://labelexpress.eu/pkg/product/Calculator/calculator.js?v=1794318178.

`LabelExpressPublicFormFields` sépare les noms et les modes du calculateur public de ceux du client historique. Il ne valide pas une configuration complète, ne gère ni session ni CSRF, et n'envoie aucune requête. Le produit doit provenir d'une configuration serveur vérifiée, pas d'une valeur libre du navigateur ; l'identifiant 84 observé sur la page n'est pas codé en dur. Les deux endpoints ne sont pas interchangeables et le client historique refuse le format JSON du calculateur public.

## Documentation WebAPI fournie le 17 mars 2025

La documentation fournisseur confirme l'endpoint historique EUR `/en/label/index/webapi`, la méthode POST, les en-têtes `Token` et `X-Requested-With`, et les codes HTTP 200, 400 (erreurs de validation), 401 et 500. Elle documente un minimum de 500 étiquettes, des côtés entre 20 et 1 000 mm avec au moins un côté de 320 mm maximum, et au plus 30 motifs. Ces limites WebAPI sont distinctes du formulaire public actuel, qui peut afficher 1 étiquette et jusqu'à 50 motifs. Les matériaux non listés dans la version 2025 (notamment `WS_HOLO` et les codes 24 h) ne sont pas supposés compatibles avec cette WebAPI.

Les codes de feuilles de la WebAPI vont de 0 à 7 (A6 à 300 × 300 mm), tandis que le formulaire public observé utilise 1 à 8. `LabelExpressWebApiSheetSize` assure cette conversion explicite ; elle n'est pas encore raccordée à un devis feuilles. Le constructeur de base envoie `resolution = standard` et `resolution_value = 0`, suivant un exemple Insomnia réussi fourni par l'utilisateur et l'ancien code WordPress. L'autre exemple réussi omet `resolution_value` dans la demande ; les deux réponses retournent `resolution_value = standard`. Ces exemples ne valident pas toutes les configurations.

Les exemples Insomnia fournis montrent une liste de propositions pour plusieurs champs `cost[]` et un objet unique pour `cost`. Les propositions contiennent notamment `quantity`, `price.amount`, `price.currency`, `resolution_value` et `weight`. L'adaptateur Yoowii utilise uniquement `cost[]` et attend une liste ; il ignore la résolution et le poids retournés. Le test de réponse multiple reprend ces données sans identifiant fournisseur.

## Comparaison manuelle de prix

Le 30 décembre 2026, une comparaison depuis les deux interfaces publiques a donné 152,09 € HT pour 12 000 étiquettes de 30 × 30 mm, papier blanc mi-brillant colle standard, CMYK, rectangle à coins arrondis, application manuelle et bobine. Le palier de 24 000 affichait 233,66 € HT sur les deux interfaces. Ces prix observés ne constituent ni un tarif garanti ni la validation du contrat API actuel ; la TVA affichée par chaque site différait et doit être calculée selon la commande Yoowii.

Une seconde comparaison pour 1 500 étiquettes de 60 × 40 mm en film PP blanc colle standard, avec les mêmes choix d'impression, de forme et d'application, donnait 80,75 € HT sur les deux sites. Le palier de 3 000 affichait 111,81 € HT sur les deux. Les paliers proposés différaient entre interfaces : comparer uniquement les quantités communes.

## Règles à valider

- La page fournisseur indique un minimum de 20 × 20 mm et un plus petit côté ne dépassant pas 320 mm. La classe `LabelDimensions` vérifie uniquement ces limites générales ; elles ne suffisent pas à déclarer une configuration fabricable. Les entiers en millimètres constituent une première hypothèse technique à confirmer face au contrat actuel.
- La page propose quatre modes, des matériaux dépendant du mode, les finitions, les motifs et les paramètres de feuilles ou de bobines. Les règles exactes, leurs codes et leurs interactions restent à relever et tester.
- L'ancienne intégration WordPress appelle `label/index/webapi` ; l'accès, la stabilité et le contrat actuel des prix, devises et quantités doivent être vérifiés. Les montants de la capture WordPress ne sont pas des tarifs de référence actuels.
- Le parcours Label Express de base utilise son propre formulaire et endpoint. Les chemins génériques `ConfiguratorKind`, de résolution des options et `PrintQuoteService::quoteForRoute` restent spécifiques à Realisaprint ou à la matrice et ne doivent pas être utilisés pour ce devis.

## Invariants pour les lots suivants

Le prix fournisseur et la marge restent côté serveur. Chaque palier affiche un prix de vente calculé par la politique tarifaire Yoowii ; le devis et le panier conservent le fournisseur, le mapping et la configuration sélectionnés. Une modification invalide le devis. Une erreur fournisseur ne doit pas provoquer un changement silencieux de fournisseur. Une ligne Sylius correspond à un lot d'étiquettes.
# Étape de raccordement WebAPI

`LabelExpressBasicQuoteService` enchaîne la validation de la configuration de base, l'appel à la passerelle fournisseur et l'application de `PrintPricingPolicy` sur le montant obtenu. Le résultat ne contient que le prix de vente en unités mineures. Le service traite uniquement la quantité sélectionnée ; les paliers, le formulaire, la résolution de la politique et des identifiants côté serveur ainsi que le panier restent à raccorder. Il ne faut pas fournir les identifiants ni la politique de prix depuis le navigateur.

Une tentative depuis l'environnement distant a reçu un HTTP 403 Cloudflare (erreur 1010), avant toute réponse WebAPI. Un test local ultérieur avec le jeton et une configuration de base a reçu HTTP 200. Les tests automatisés utilisent des réponses simulées ; les configurations avancées et l'accès depuis la préproduction restent à vérifier. Ne pas chercher à contourner la protection.

Le message `CalculateLabelExpressBasicQuote` est traité par Messenger de façon synchrone et transmet uniquement les options du client. Son handler charge le token depuis la variable serveur `YOOWII_LABELEXPRESS_TOKEN` et la politique de prix depuis `RetailPrintPricingPolicyProvider`. Un token absent empêche tout appel ; ne jamais placer le token dans le message, le dépôt, le navigateur ou les journaux. Le message n'est routé vers aucune file persistante. L'injection du secret ne constitue pas un déploiement : il doit être configuré dans l'environnement autorisé, par exemple via les secrets Symfony. La disponibilité du serveur chez Label Express et le contrat de réponse doivent être vérifiés avant tout raccordement au panier.

Une fois l'accès autorisé et le secret configuré, `php bin/console yoowii:labelexpress:check-quote` vérifie le parcours pour 12 000 étiquettes papier 30 × 30 mm et affiche seulement le prix de vente HT. La commande ne crée aucune commande fournisseur ni panier et ne révèle pas le secret ou le corps d'une erreur. Un échec ne permet pas de distinguer à lui seul un refus réseau, un secret non valide et une réponse fournisseur incompatible.

Un essai local en multipart a reçu un HTTP 400 signalant le champ `thimble_radius` lorsque celui-ci valait `0`. Avec `thimble_radius = 76`, comme dans un exemple fourni, `resolution = standard` et `resolution_value = 0`, la WebAPI a renvoyé HTTP 200 et l'adaptateur a accepté la réponse pour le devis de base. La commande complète a également réussi après démarrage de MySQL, nécessaire au bus Messenger local. Cette observation ne confirme pas les autres configurations ni les valeurs possibles des champs de résolution.


En préproduction, `compose.preprod.yml` transmet `YOOWII_LABELEXPRESS_TOKEN` au service PHP depuis `/opt/yoowii/preprod/.env`. Après déploiement de la branche et configuration du secret sur le VPS, recréer le service PHP avec la procédure de déploiement habituelle pour qu'il reçoive la nouvelle variable. Ne pas afficher la configuration Compose résolue dans les journaux et ne jamais versionner le secret.

## Snapshot du devis de base

`LabelExpressBasicPricingSnapshotCreator` vérifie le fournisseur, le driver déclaré, la route et le mapping publié et effectif avant tout appel. Il utilise le handler Messenger de devis, puis crée un `PricingSnapshot` immuable avec la configuration client, les paramètres fournisseur validés, la quantité, le prix de vente, la version de marge et la route sélectionnée. La trace distingue `labelexpress_api`. Le snapshot ne contient ni identifiant secret ni coût fournisseur. Le contrôleur de devis stocke ce snapshot dans `PrintQuoteStore` ; un test couvre le formulaire, le fournisseur simulé, le stockage en session et l'ajout panier.

## Parcours storefront de base

Le driver `labelexpress_labels` propose un formulaire restreint : dimensions, quantité de 500 à 1 000 000, cinq matériaux de base, impression compatible et forme. Un seul motif, application manuelle, bobine et absence de finition sont imposés. Les options avancées, feuilles, 24 h et répartition de motifs ne sont pas encore disponibles. La forme rectangulaire nécessite le choix des coins ; ils ne s'appliquent pas aux autres formes. Les règles serveur restent obligatoires, y compris les compatibilités matériau/impression et dimensions.

Le calcul POST vérifie produit, canal, devise EUR, route et mapping publiés, ainsi que le formulaire et le jeton CSRF lié aux identifiants de route et de mapping. Le snapshot issu de Messenger est stocké dans la session via `PrintQuoteStore`. Le devis affiché est en lecture seule ; le lien de modification abandonne l'affichage du devis et requiert un nouveau calcul. L'ajout au panier utilise le contrôleur existant et son jeton CSRF, qui consomme le devis en session et fige le snapshot. Le driver est disponible uniquement pour une route fournisseur éligible avec un mapping déclaré `yoowii.configurator_driver = labelexpress_labels` ; ce changement ne crée ni produit ni mapping et ne déploie rien.

## Publication du mapping de base dans le back-office

Créer d’abord un fournisseur actif de code `labelexpress` en mode API, une référence fournisseur active, un produit print Sylius actif doté d’une variante active et d’une définition valide, ainsi qu’une route active sans conflit de priorité reliant ce produit et cette référence. Le produit doit être affecté au canal voulu. Depuis **Mappings API**, créer ensuite le mapping en brouillon avec le même code produit et le JSON exact suivant :

```json
{"yoowii":{"configurator_driver":"labelexpress_labels"}}
```

L’action **Tester et publier** est réservée aux administrateurs et protégée par CSRF. Elle vérifie les prérequis, effectue un devis WebAPI réel de contrôle (30 × 30 mm, 12 000 étiquettes papier, sans commande) avec le token et la marge configurés côté serveur, puis publie seulement si le devis est valable. Aucun produit ou route n’est activé automatiquement. Une autre version publiée et active sur une période chevauchante est refusée : la désactiver manuellement après vérification. Les devis et commandes déjà créés gardent leur snapshot. La publication concurrente d’une même référence est sérialisée en base et revérifiée après le contrôle API. Un mapping déjà publié actif est traité de manière idempotente.

La publication ne valide que le parcours de base, pas les combinaisons avancées, ni la configuration d’un canal, la livraison ou la commande fournisseur. Un refus réseau, un token absent ou un échec du contrôle fournisseur empêche la publication. La gestion du catalogue de produits/définitions et la recette navigateur restent à vérifier dans l’environnement cible ; aucun produit, route ou secret n’est créé par ce lot.
