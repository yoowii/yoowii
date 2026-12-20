# Homepage composable Happy CMS

La route `sylius_shop_homepage`, le layout et les quatre hookables Sylius restent en place. Le réglage `YOOWII_CMS_HOMEPAGE_ENABLED` vaut `1` par défaut et active la recherche d'une composition dans les environnements où Happy CMS est chargé. La valeur `0` permet de désactiver la composition et de revenir à Sylius. En production, le plugin n'est pas chargé : le fournisseur vide conserve la homepage Sylius, même lorsque ce réglage vaut `1`.

## Identification et publication

Dans l'administration des pages Happy CMS, créer une page « Accueil Yoowii », choisir son canal et cocher **Composition de la homepage Yoowii**. Cette case est indépendante de la case native « homepage » : ne pas utiliser cette dernière pour raccorder la page à `/`. Le nom et le slug ne servent pas à identifier la composition. Ne cocher cette case que sur une page par canal : si plusieurs pages sont désignées, même lorsqu'une seule est publiée, le site revient à la homepage Sylius.

Une page doit être publiée et contenir au moins un bloc publié, connu et doté de données publiées dans la locale courante. Les blocs sont rendus dans leur ordre publié ; les modifications, suppressions et déplacements enregistrés dans le brouillon ne sont visibles qu'après republication. Le rendu utilise le helper de blocs natif avec l'aperçu désactivé et les protections de sanitisation habituelles. Les assets déclarés par les blocs sont collectés par les helpers natifs et dédupliqués sur la homepage.

Les migrations additives sont séparées pour les environnements de test CMS et la préproduction. La migration de préproduction conserve ses garde-fous : elle exige l'environnement `preprod`, l'autorisation explicite et le nom de la base ciblée. Appliquer la migration avant d'accéder à l'administration CMS avec le nouveau modèle. Ne jamais l'exécuter sur la base historique d'origine.

## Recette locale à effectuer

La composition est activée par défaut dans le Compose local et celui de préproduction lorsque le CMS y est chargé. Après application autorisée de la migration sur une base isolée, relancer le service PHP local avec `docker compose -p yoowii-happy-local -f compose.happy-local.yml up -d --no-deps php`. Cette commande recrée le conteneur PHP sans supprimer les volumes. Pour tester le repli, définir explicitement `YOOWII_CMS_HOMEPAGE_ENABLED=0` avant la recréation. Le réglage seul n'active pas le plugin en production et n'autorise aucun déploiement.

1. Ouvrir `http://localhost:18086/fr_FR/` et relever les quatre sections Sylius, avec le flag à `0`.
2. Activer `YOOWII_CMS_HOMEPAGE_ENABLED=1` sur le service PHP local. Ouvrir l'administration CMS avec un compte habilité et créer une page « Accueil Yoowii » pour le canal courant. Cocher uniquement la case **Composition de la homepage Yoowii** et enregistrer.
3. Dans son builder, ajouter deux blocs « Section produits Yoowii », choisir des produits disponibles dans le canal et la locale, activer le mode carrousel et donner des titres distincts. Enregistrer sans publier : la homepage doit encore afficher les quatre sections Sylius.
4. Publier en `fr_FR`. La homepage doit afficher les deux nouvelles sections dans l'ordre choisi, sans les anciennes sections centrales. Vérifier la navigation et la lecture automatique des deux carrousels ; les fichiers `/yoowii/product-section/product-section.css` et `.js` ne doivent apparaître qu'une fois chacun.
5. Inverser les blocs et enregistrer le brouillon : la homepage conserve son ordre publié. Republier : l'ordre doit changer. Dépublier la page : les quatre sections Sylius réapparaissent.
6. Vérifier une autre locale, un autre canal, une composition vide et deux pages désignées pour le même canal : aucun de ces cas ne doit exposer un brouillon ; une composition absente ou ambiguë doit revenir à Sylius.
7. Conserver le flag à `1` pour la composition ; définir `0` si le repli Sylius est souhaité.

## Hero Yoowii

Le builder propose « Hero Yoowii » parmi ses blocs. Il partage la structure et les classes de la bannière Sylius ; le bloc natif texte/image ne propose pas les deux images responsives, la hauteur et l'overlay nécessaires. Choisir les images dans la médiathèque publique : l'image mobile remplace l'image ordinateur jusqu'à 767 px, et l'image disponible sert de repli si une seule est renseignée. Elles sont décoratives (texte alternatif vide) ; les informations utiles doivent figurer dans le titre ou la description. Le titre, le sous-titre, la description, les deux libellés et destinations, l'alignement, la hauteur et l'assombrissement sont éditables. Les textes sont affichés comme texte brut. Les liens acceptent les chemins absolus locaux, ancres et URL HTTP(S), mailto ou tel ; un bouton incomplet ou dont la destination est invalide n'est pas affiché.

Ajouter et déplacer le Hero comme les autres blocs : la page publique conserve l'ordre et les valeurs publiés jusqu'à republication. Sans composition publiée admissible, la bannière Sylius conserve son image, son logo, ses liens et son indicateur de défilement d'origine. Vérifier le contraste des textes avec les images et l'overlay choisis, notamment sur mobile.
