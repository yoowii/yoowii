# Section produits Yoowii

Dans le builder Happy CMS d'une page, ajouter « Section produits Yoowii ». Choisir une source :

- **Sélection manuelle** : ajouter une ligne par produit, filtrer la liste par nom ou code, sélectionner le produit puis déplacer les lignes pour définir leur ordre. Les codes sont conservés dans le contenu CMS. Un produit supprimé reste identifiable dans le formulaire et peut être retiré.
- **Taxon** : choisir un taxon, éventuellement inclure ses descendants ; l'ordre est celui du catalogue Sylius.

Renseigner le titre, le sous-titre, la limite (1 à 24), la grille ou le carrousel, l'affichage du prix et éventuellement le libellé et l'URL du lien. Enregistrer le brouillon, contrôler l'aperçu puis publier les langues souhaitées.

En mode carrousel, les options permettent de régler la lecture automatique (désactivée par défaut), son délai, la boucle, les flèches, les points de pagination, la pause au survol et le nombre de cartes par largeur d'écran. La lecture automatique est suspendue pendant le focus et les interactions, et désactivée si le système demande une réduction des animations. Le carrousel utilise le défilement natif et ne dépend d'aucune bibliothèque supplémentaire.

Les produits désactivés, hors canal, sans traduction et slug dans la locale ou sans variante active et prix de canal sont exclus. Les sélections vides sont signalées en aperçu. Les cartes sont les composants Sylius du thème, sans appel fournisseur. Pour les produits de type impression ou devis, aucun prix de canal n'est considéré comme un prix d'appel fiable : la section indique « Prix sur configuration ». Cette décision prudente ne modifie pas l'affichage hors section ni les prix enregistrés.

Les scripts et styles du bloc sont des fichiers locaux servis directement depuis `public/yoowii/product-section/` ; aucune compilation Webpack ni dépendance CDN n'est nécessaire.
