# Slider Hero Yoowii

Le bloc « Slider Hero Yoowii » est disponible dans les pages Happy CMS. Il utilise une collection ordonnée de diapositives stockée dans les données du bloc : les images restent des références à la médiathèque. Ajouter, supprimer ou déplacer les diapositives avec les commandes de collection. La duplication n'est pas proposée par cette collection. Chaque diapositive reprend les champs, les choix et la validation des liens du Hero simple. Les textes sont affichés en texte brut et les liens invalides sont masqués au rendu.

La lecture automatique est désactivée par défaut ; le délai est compris entre 1 000 et 60 000 ms et la transition entre 0 et 5 000 ms. Boucle, fondu ou glissement, flèches, pagination, pause au survol et au focus sont configurables. Si la lecture automatique est choisie, un bouton permet de l'arrêter ; elle n'est pas démarrée lorsque la réduction des animations est demandée. Utiliser des images adaptées au cadrage et vérifier le contraste de l'overlay.

Le bloc utilise Splide 4.1.4 installé par npm, sans CDN. Avec Node 22, reconstruire ses fichiers publics uniquement avec `npm run build:hero-slider`. Les assets sont déclarés dans le bloc, chargés uniquement lorsqu'il est rendu et dédupliqués par requête. Le HTML reste lisible sans JavaScript. Le Hero simple et le repli Sylius gardent leur rendu historique.

## Recette locale à effectuer

Dans le builder de la page « Accueil Yoowii », ajouter le bloc, créer trois diapositives en choisissant les médias et les liens, puis enregistrer et publier dans la locale souhaitée. Vérifier les tailles 1440, 1024, 768, 390 et 375 px, les CTA, les flèches, la pagination, le tactile, la pause et la préférence de réduction des animations. Ajouter un second slider et vérifier son indépendance. Réordonner les diapositives en brouillon et vérifier que l'ordre public ne change qu'après republication ; dépublier la composition et vérifier le repli Sylius. Vérifier également l'aperçu, les autres locales et canaux et les textes longs. Ne pas considérer cette recette comme accomplie sans vérification réelle.

## État de validation

Les tests automatisés contrôlent le formulaire et les bornes, le rendu des médias et CTA, la déduplication des assets et le cycle de vie JavaScript avec des instances Splide simulées. Les tests existants de publication et du Hero historique sont également exécutés. La recette interactive du builder, le rendu responsive réel et le cycle de publication d'un slider restent à vérifier dans le navigateur : l'attachement du navigateur à localhost a échoué dans l'environnement de travail. Aucun changement de contenu ni publication de recette n'a été effectué.
