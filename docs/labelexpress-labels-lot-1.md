# Label Express : socle étiquettes

Ce premier incrément définit les quatre modes observés (base, avancé, premium et feuilles), une valeur objet pour les dimensions en millimètres et un driver de présentation dédié. Il est basé sur la branche `preprod` et l'issue #80.

Le driver est volontairement absent de `PrintConfiguratorDriverRegistry` : un mapping qui le référence reste inéligible dans le storefront tant que la définition de produit, le formulaire, la validation complète, le service de prix et le panier ne sont pas raccordés. Aucun fournisseur, route ou produit n'est créé par cet incrément.

`LabelExpressLabelOptions` contient les matériaux par mode et les codes des huit formats de feuille relevés le 30 décembre 2026 sur la page française. En particulier, le film holographique `WS_HOLO` est présent en modes avancé, premium et feuilles, et A6 porte le code `1` ; ces valeurs diffèrent de l'ancien exemple WordPress. Ce catalogue est un instantané à vérifier lors de l'intégration fournisseur, pas une garantie de disponibilité.

`LabelDesignDistribution` vérifie que 1 à 50 motifs reçoivent ensemble la quantité totale, sans quantité négative. Une répartition nulle sur un motif n'est pas refusée à ce stade : son acceptation par le fournisseur doit encore être confirmée. Ces validations générales ne constituent pas une configuration complète ni un devis.

`LabelExpressConfigurationValidator` contrôle un sous-ensemble des règles observées sur le formulaire actuel : matériau disponible dans le mode, quantité minimale par matériau, impression blanche, forme et coins, compatibilité du boîtier avec l'application et les supports 24 h, et format de feuille. Les minima observés sont 1 pour les cinq supports standards référencés et 500 pour les autres supports du catalogue ; ils doivent être revérifiés lors du branchement fournisseur. Ce contrôle n'inclut pas encore les finitions, la taille effective de la feuille, les contraintes d'enroulement ou les réponses du fournisseur : il ne suffit pas pour autoriser un achat.

Les validateurs complémentaires `LabelExpressFinishingValidator` et `LabelExpressRollValidator` vérifient les contrôles et les codes relevés sur le site. Ils restent indépendants et ne sont pas encore reliés au contrôleur de devis. Les compatibilités fines entre matériau, finition et supports 24 h ainsi que la capacité des feuilles doivent être confirmées avant utilisation pour la vente.

`LabelExpressRetailPriceCalculator` applique `PrintPricingPolicy` à chaque proposition fournisseur normalisée en unités monétaires mineures. Il refuse les montants invalides, les devises mélangées, les doublons, les débordements et l'absence de la quantité demandée. Il ne retourne que la devise, la quantité sélectionnée et les prix de vente. Cette classe ne contacte pas Label Express et ne constitue pas un devis utilisable par le panier ; l'activation du client HTTP et la validation complète restent à réaliser.

`LabelExpressLegacyPriceClient` expérimente le contrat de l'ancien endpoint WordPress derrière `LabelExpressSupplierPriceGateway`. Il limite les champs et quantités, désactive les redirections, masque les erreurs techniques et normalise uniquement les montants décimaux positifs pour les quantités demandées. Les tests utilisent des réponses simulées, pas une capture HTTP réelle. L'encodage du formulaire, l'authentification, la devise EUR supposée en l'absence de devise dans la réponse et les champs avancés doivent être vérifiés avec le fournisseur avant toute activation. Le client n'est pas relié au storefront ni à un handler Messenger ; les identifiants doivent être injectés côté serveur lors de l'intégration, jamais copiés depuis le ZIP.

`LabelExpressBasicQuoteRequestBuilder` prépare les champs du contrat historique pour un sous-ensemble volontairement limité : mode de base, un seul motif, application manuelle et bobine. Il applique les validateurs avant de construire les paramètres, et refuse notamment les matériaux 24 h et les motifs multiples dont le contrat n'est pas encore vérifié. Les quantités de devis sont transmises séparément au client HTTP ; aucun prix ou identifiant n'est issu des paramètres du navigateur. Les valeurs techniques historiques restent à comparer au contrat fournisseur actuel avant tout appel réel ou activation.

## Deux contrats de prix distincts

L'ancien WordPress utilise `POST /en/label/index/webapi` et traite une liste de prix par quantité. Le calculateur public actuel, d'après le code chargé par la page, utilise `POST /fr/product/calculate-price/`, un formulaire `multipart/form-data` avec `X-Requested-With` et un jeton `X-CSRF-Token` associé à la page. Il envoie un `product_id`, un `calculator_type` et une quantité `cost` ; le client lit notamment `success`, `price_netto`, `price_brutto`, `vat_amount` et les paliers `proposals`. Les champs consommés par le navigateur ne suffisent pas à confirmer les types exacts d'une réponse HTTP réelle ni les conditions d'accès serveur. Sources : https://labelexpress.eu/fr/calculateur-d-etiquettes.html et https://labelexpress.eu/pkg/product/Calculator/calculator.js?v=1794318178.

`LabelExpressPublicFormFields` sépare les noms et les modes du calculateur public de ceux du client historique. Il ne valide pas une configuration complète, ne gère ni session ni CSRF, et n'envoie aucune requête. Le produit doit provenir d'une configuration serveur vérifiée, pas d'une valeur libre du navigateur ; l'identifiant 84 observé sur la page n'est pas codé en dur. Les deux endpoints ne sont pas interchangeables et le client historique refuse le format JSON du calculateur public.

## Documentation WebAPI fournie le 17 mars 2025

La documentation fournisseur confirme l'endpoint historique EUR `/en/label/index/webapi`, la méthode POST, les en-têtes `Token` et `X-Requested-With`, et les codes HTTP 200, 400 (erreurs de validation), 401 et 500. Elle documente un minimum de 500 étiquettes, des côtés entre 20 et 1 000 mm avec au moins un côté de 320 mm maximum, et au plus 30 motifs. Ces limites WebAPI sont distinctes du formulaire public actuel, qui peut afficher 1 étiquette et jusqu'à 50 motifs. Les matériaux non listés dans la version 2025 (notamment `WS_HOLO` et les codes 24 h) ne sont pas supposés compatibles avec cette WebAPI.

Les codes de feuilles de la WebAPI vont de 0 à 7 (A6 à 300 × 300 mm), tandis que le formulaire public observé utilise 1 à 8. `LabelExpressWebApiSheetSize` assure cette conversion explicite ; elle n'est pas encore raccordée à un devis feuilles. La documentation indique `resolution = standard` dans la liste des champs mais utilise `resolution_value = standard` dans ses exemples ; le constructeur de demande de base transmet les deux en attendant un contrôle réel. Le PDF ne donne pas de schéma précis des réponses de succès : le format accepté par le client historique reste à vérifier avec une réponse réelle avant activation.

## Comparaison manuelle de prix

Le 30 décembre 2026, une comparaison depuis les deux interfaces publiques a donné 152,09 € HT pour 12 000 étiquettes de 30 × 30 mm, papier blanc mi-brillant colle standard, CMYK, rectangle à coins arrondis, application manuelle et bobine. Le palier de 24 000 affichait 233,66 € HT sur les deux interfaces. Ces prix observés ne constituent ni un tarif garanti ni la validation du contrat API actuel ; la TVA affichée par chaque site différait et doit être calculée selon la commande Yoowii.

Une seconde comparaison pour 1 500 étiquettes de 60 × 40 mm en film PP blanc colle standard, avec les mêmes choix d'impression, de forme et d'application, donnait 80,75 € HT sur les deux sites. Le palier de 3 000 affichait 111,81 € HT sur les deux. Les paliers proposés différaient entre interfaces : comparer uniquement les quantités communes.

## Règles à valider

- La page fournisseur indique un minimum de 20 × 20 mm et un plus petit côté ne dépassant pas 320 mm. La classe `LabelDimensions` vérifie uniquement ces limites générales ; elles ne suffisent pas à déclarer une configuration fabricable. Les entiers en millimètres constituent une première hypothèse technique à confirmer face au contrat actuel.
- La page propose quatre modes, des matériaux dépendant du mode, les finitions, les motifs et les paramètres de feuilles ou de bobines. Les règles exactes, leurs codes et leurs interactions restent à relever et tester.
- L'ancienne intégration WordPress appelle `label/index/webapi` ; l'accès, la stabilité et le contrat actuel des prix, devises et quantités doivent être vérifiés. Les montants de la capture WordPress ne sont pas des tarifs de référence actuels.
- Avant activation, adapter aussi `ConfiguratorKind`, la résolution des options et `PrintQuoteService::quoteForRoute` : ils contiennent actuellement des chemins spécifiques à Realisaprint ou à la matrice.

## Invariants pour les lots suivants

Le prix fournisseur et la marge restent côté serveur. Chaque palier affiche un prix de vente calculé par la politique tarifaire Yoowii ; le devis et le panier conservent le fournisseur, le mapping et la configuration sélectionnés. Une modification invalide le devis. Une erreur fournisseur ne doit pas provoquer un changement silencieux de fournisseur. Une ligne Sylius correspond à un lot d'étiquettes.
# Étape de raccordement WebAPI

`LabelExpressBasicQuoteService` enchaîne la validation de la configuration de base, l'appel à la passerelle fournisseur et l'application de `PrintPricingPolicy` sur le montant obtenu. Le résultat ne contient que le prix de vente en unités mineures. Le service traite uniquement la quantité sélectionnée ; les paliers, le formulaire, la résolution de la politique et des identifiants côté serveur ainsi que le panier restent à raccorder. Il ne faut pas fournir les identifiants ni la politique de prix depuis le navigateur.

Une tentative de devis depuis l'environnement de développement a reçu un HTTP 403 Cloudflare (erreur 1010), avant toute réponse WebAPI. Le format réel de la réponse, la prise en charge des champs de résolution et le fonctionnement du client ne sont donc pas confirmés. Les tests restent simulés. Faire valider l'accès par Label Express avant un nouveau test ; ne pas chercher à contourner la protection. Le driver reste non enregistré.

Le message `CalculateLabelExpressBasicQuote` est traité par Messenger de façon synchrone et transmet uniquement les options du client. Son handler charge le token depuis la variable serveur `YOOWII_LABELEXPRESS_TOKEN` et la politique de prix depuis `RetailPrintPricingPolicyProvider`. Un token absent empêche tout appel ; ne jamais placer le token dans le message, le dépôt, le navigateur ou les journaux. Le message n'est routé vers aucune file persistante. L'injection du secret ne constitue pas un déploiement : il doit être configuré dans l'environnement autorisé, par exemple via les secrets Symfony. La disponibilité du serveur chez Label Express et le contrat de réponse doivent être vérifiés avant tout raccordement au panier.

Une fois l'accès autorisé et le secret configuré, `php bin/console yoowii:labelexpress:check-quote` vérifie le parcours pour 12 000 étiquettes papier 30 × 30 mm et affiche seulement le prix de vente HT. La commande ne crée aucune commande fournisseur ni panier et ne révèle pas le secret ou le corps d'une erreur. Un échec ne permet pas de distinguer à lui seul un refus réseau, un secret non valide et une réponse fournisseur incompatible.


### Formulaire fournisseur réutilisé — premier périmètre

Le storefront utilise le formulaire et les scripts de présentation issus de la copie WordPress, chargés uniquement pour Label Express. L'adaptateur désactive les options non prises en charge (autres calculateurs, plusieurs fichiers, application automatique, boîtier et matériaux 24 h). Le premier parcours conserve un fichier, l'application manuelle, la bobine et aucune finition ni perforation. Une option hors périmètre doit être refusée, et non remplacée silencieusement.

Le formulaire Symfony avec son jeton CSRF est envoyé automatiquement après une modification valide. Le serveur demande à la WebAPI la quantité choisie et, dans la limite de 1 000 000, les paliers à 2, 5 et 10 fois cette quantité. Il applique la politique de marge à chaque prix et crée un devis uniquement pour la quantité choisie ; les autres paliers ne sont pas commandables sans recalcul. Le navigateur efface immédiatement l'ancien devis, annule la requête précédente et ignore toute réponse périmée. Le récapitulatif utilise l'événement commun `yoowii:configuration-update`. Les quatre onglets sont visibles, mais seul le calculateur de base est actif. Les règles et options de la copie historique doivent être confrontées au calculateur fournisseur actuel avant d'activer d'autres parcours.

### Préparation des modes avancé, premium et feuilles

`LabelExpressExtendedQuoteRequestBuilder` prépare les champs WebAPI documentés pour les trois modes : matériaux, finitions, perforation, application, boîtiers et bobines, nombre de motifs et conversion des formats de feuilles. Il réutilise les validateurs du domaine et rejette notamment les combinaisons incompatibles, les quantités non réparties ou les motifs vides, ainsi que plus de 30 motifs. Les paramètres non applicables ne sont pas acceptés silencieusement. La répartition et les noms de motifs doivent également être conservés dans le snapshot et la commande avant d'activer leur saisie.

Cette préparation ne branche pas encore le calculateur public ni le parcours panier. La documentation WebAPI ne précise pas les couleurs des dorures ni le calcul des étiquettes par feuille, et le comportement de la valeur `sheet_size=0` doit être confirmé par un devis réel A6. Les trois onglets demeurent indisponibles jusqu'à validation de ces contrats, du snapshot, du panier et des choix affichés. Aucun résultat de devis réel n'est déduit des tests simulés.
