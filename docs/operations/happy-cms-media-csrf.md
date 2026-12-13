# Gestionnaire média Happy CMS

Le formulaire d'édition d'un bloc est servi dans une iframe indépendante. Le gestionnaire Vue historique utilise le jeton média de session Happy CMS, distinct des jetons Symfony de formulaire. Le template de l'iframe et celui de la médiathèque autonome le rendent avant les scripts du fournisseur. Le transport local ajoute l'en-tête uniquement aux routes de mutation média de la même origine, y compris les fragments Dropzone ; il conserve un en-tête déjà fourni et ne dépend pas de l'initialisation préalable d'Axios. Les contrôles serveur et les restrictions de fichiers restent actifs.

Le paquet Happy CMS 2.3.5 observé contient `workers/audio.js`, qui charge `15.aa0db036.js`, mais ne contient pas ce fragment. Le worker sert aux métadonnées audio et est créé au chargement du gestionnaire. Son import échoue avec une réponse HTTP 404. La publication d'un jeu d'assets fournisseur complet et cohérent reste nécessaire ; ne pas remplacer ce fragment par un fichier vide.

La recette de référence reste la création d'un dossier et d'un sous-dossier depuis le Hero, l'envoi d'une image, sa sélection puis l'enregistrement et la prévisualisation du brouillon. Les tests HTTP isolés couvrent le stockage et les refus, mais ne remplacent pas cette recette navigateur ni un test réel des fragments.
