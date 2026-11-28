# Architecture et catalogue

Les bundles, routes, entités Doctrine, services et stockage CMS sont limités à `happy_poc`. Les entités générées résident sous `src/Yoowii/HappyCms`. Les routes et le thème du magasin existant restent en place. Les réponses du POC portent `X-Robots-Tag: noindex` et `Cache-Control: private, no-store` ; ces en-têtes ne sont pas une protection d'accès.

Les blocs personnalisés Yoowii demandés ne sont pas encore implémentés : hero, produits, catégories, services, texte/image, réassurance, FAQ et CTA. Aucun mode de sélection de produits, formulaire de devis, page de démonstration ni contenu juridique n'a été livré. Le plugin propose ses propres blocs, mais ils ne sont pas validés comme blocs Yoowii ; certains templates utilisent du HTML brut et nécessitent une analyse XSS avant toute utilisation.

L'affichage des pages CMS, les brouillons, les canaux, les locales, la prévisualisation et les droits fins n'ont pas encore été validés par un parcours connecté. La homepage existante reste le retour arrière naturel tant qu'aucune substitution n'est implémentée.
