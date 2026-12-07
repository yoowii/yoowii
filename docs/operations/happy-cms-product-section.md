# Section produits Yoowii

Dans le builder Happy CMS d'une page, ajouter « Section produits Yoowii ». Choisir une source :

- **Sélection manuelle** : ajouter une ligne par produit, filtrer la liste par nom ou code, sélectionner le produit puis déplacer les lignes pour définir leur ordre. Les codes sont conservés dans le contenu CMS. Un produit supprimé reste identifiable dans le formulaire et peut être retiré.
- **Taxon** : choisir un taxon, éventuellement inclure ses descendants ; l'ordre est celui du catalogue Sylius.
- **Nouveautés** : produits les plus récents, avec une période facultative de 7, 30 ou 90 jours. Les dates identiques sont départagées par l'identifiant du produit.
- **Meilleures ventes** : quantités commandées regroupées par produit, toutes variantes confondues ; période de 7, 30 ou 90 jours ou toutes périodes.
- **Derniers produits commandés** : produits publics des commandes les plus récentes, sans information sur les clients ou les commandes.
- **Promotions catalogue** : produits dont la variante utilisée par la carte possède un prix effectivement réduit et une promotion catalogue Sylius appliquée, active, en cours et associée au canal. Les promotions panier conditionnelles ne sont pas incluses.

Les classements de commandes ne retiennent que les commandes du canal dont le checkout est terminé, dont l'état est `new` ou `fulfilled` et dont le paiement est `paid`. Les commandes annulées, impayées et remboursées, y compris partiellement, sont exclues : une quantité remboursée par ligne ne peut pas être déduite avec certitude des états de paiement disponibles. Les résultats reflètent uniquement les données existantes ; aucune vente n'est inventée. Les égalités sont départagées par l'identifiant du produit décroissant.

Les listes de codes des deux sources de commandes sont mises en cache cinq minutes, celles des promotions une minute, par canal, locale, source, période et limite. Les produits et la validité des promotions sont revérifiés lors de chaque affichage ; un produit retiré ou une promotion expirée ne reste donc pas affiché à cause du cache. Les nouvelles entrées peuvent apparaître au plus tard à son expiration. Le cache ne contient aucune donnée client.

Renseigner le titre, le sous-titre, la limite (1 à 24), la grille ou le carrousel, l'affichage du prix et éventuellement le libellé et l'URL du lien. Enregistrer le brouillon, contrôler l'aperçu puis publier les langues souhaitées.

En mode carrousel, les options permettent de régler la lecture automatique (désactivée par défaut), son délai, la boucle, les flèches, les points de pagination, la pause au survol et le nombre de cartes par largeur d'écran. La lecture automatique est suspendue pendant le focus et les interactions, et désactivée si le système demande une réduction des animations. Le carrousel utilise le défilement natif et ne dépend d'aucune bibliothèque supplémentaire.

Les produits désactivés, hors canal, sans traduction et slug dans la locale ou sans variante active et prix de canal sont exclus. Les sélections vides sont signalées en aperçu. Les cartes sont les composants Sylius du thème, sans appel fournisseur. Pour les produits de type impression ou devis, aucun prix de canal n'est considéré comme un prix d'appel fiable : la section indique « Prix sur configuration ». Cette décision prudente ne modifie pas l'affichage hors section ni les prix enregistrés.

Les scripts et styles du bloc sont des fichiers locaux servis directement depuis `public/yoowii/product-section/` ; aucune compilation Webpack ni dépendance CDN n'est nécessaire.
