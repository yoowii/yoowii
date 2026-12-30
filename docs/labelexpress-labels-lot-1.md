# Label Express : socle étiquettes

Ce premier incrément définit les quatre modes observés (base, avancé, premium et feuilles), une valeur objet pour les dimensions en millimètres et un driver de présentation dédié. Il est basé sur la branche `preprod` et l'issue #80.

Le driver est volontairement absent de `PrintConfiguratorDriverRegistry` : un mapping qui le référence reste inéligible dans le storefront tant que la définition de produit, le formulaire, la validation complète, le service de prix et le panier ne sont pas raccordés. Aucun fournisseur, route ou produit n'est créé par cet incrément.

`LabelExpressLabelOptions` contient les matériaux par mode et les codes des huit formats de feuille relevés le 30 décembre 2026 sur la page française. En particulier, le film holographique `WS_HOLO` est présent en modes avancé, premium et feuilles, et A6 porte le code `1` ; ces valeurs diffèrent de l'ancien exemple WordPress. Ce catalogue est un instantané à vérifier lors de l'intégration fournisseur, pas une garantie de disponibilité.

`LabelDesignDistribution` vérifie que 1 à 50 motifs reçoivent ensemble la quantité totale, sans quantité négative. Une répartition nulle sur un motif n'est pas refusée à ce stade : son acceptation par le fournisseur doit encore être confirmée. Ces validations générales ne constituent pas une configuration complète ni un devis.

`LabelExpressConfigurationValidator` contrôle un sous-ensemble des règles observées sur le formulaire actuel : matériau disponible dans le mode, quantité minimale par matériau, impression blanche, forme et coins, compatibilité du boîtier avec l'application et les supports 24 h, et format de feuille. Les minima observés sont 1 pour les cinq supports standards référencés et 500 pour les autres supports du catalogue ; ils doivent être revérifiés lors du branchement fournisseur. Ce contrôle n'inclut pas encore les finitions, la taille effective de la feuille, les contraintes d'enroulement ou les réponses du fournisseur : il ne suffit pas pour autoriser un achat.

## Règles à valider

- La page fournisseur indique un minimum de 20 × 20 mm et un plus petit côté ne dépassant pas 320 mm. La classe `LabelDimensions` vérifie uniquement ces limites générales ; elles ne suffisent pas à déclarer une configuration fabricable. Les entiers en millimètres constituent une première hypothèse technique à confirmer face au contrat actuel.
- La page propose quatre modes, des matériaux dépendant du mode, les finitions, les motifs et les paramètres de feuilles ou de bobines. Les règles exactes, leurs codes et leurs interactions restent à relever et tester.
- L'ancienne intégration WordPress appelle `label/index/webapi` ; l'accès, la stabilité et le contrat actuel des prix, devises et quantités doivent être vérifiés. Les montants de la capture WordPress ne sont pas des tarifs de référence actuels.
- Avant activation, adapter aussi `ConfiguratorKind`, la résolution des options et `PrintQuoteService::quoteForRoute` : ils contiennent actuellement des chemins spécifiques à Realisaprint ou à la matrice.

## Invariants pour les lots suivants

Le prix fournisseur et la marge restent côté serveur. Chaque palier affiche un prix de vente calculé par la politique tarifaire Yoowii ; le devis et le panier conservent le fournisseur, le mapping et la configuration sélectionnés. Une modification invalide le devis. Une erreur fournisseur ne doit pas provoquer un changement silencieux de fournisseur. Une ligne Sylius correspond à un lot d'étiquettes.
