# Écart entre Happy CMS en préproduction et la production

État relevé sur l'arbre équivalent au commit applicatif `237d748ad58990d58b434519b592b4675179f8a1`. Document de conception, aucun changement appliqué au VPS.

## Constat

- Les cinq bundles CMF, Sitemap, TinyMCE, Easy CRUD et Happy CMS dans `config/bundles.php` sont enregistrés pour `happy_poc`, `happy_integration` et `preprod`, mais pas `prod`.
- Les routes, services, mappings, médias, composants et paramètres Happy CMS sont importés dans les configurations `preprod`. Le matcher de prévisualisation refuse les environnements autres que `happy_poc`, `happy_integration` et `preprod`.
- Les deux migrations CMS préprod refusent explicitement toute valeur de `APP_ENV` autre que `preprod` et nécessitent une approbation et le nom de la base ciblée. Ne pas les déverrouiller sur une base de production.
- Les configurations avec blocs `when@prod` réappliquent explicitement leurs réglages à `preprod` (framework, Doctrine, routage, logs et icônes). Tout environnement supplémentaire doit gérer ces paramètres et vérifier aussi les paquets `config/packages/prod`.
- `PocResponseSubscriber`, importé avec les services CMS, ajoute `noindex, nofollow, noarchive` et `Cache-Control: private, no-store` aux réponses principales. Ce comportement convient à la phase d'essai protégée mais doit être étudié pour l'ouverture publique.

## Travail avant lancement CMS en production

Définir et implémenter une configuration CMS de production isolée avec routes/services et matcher adaptés, en conservant la configuration prod existante sans activer les services de test. Créer une stratégie de migrations de production dédiée, avec identité de base explicitement vérifiée, indépendante des classes de préprod. Ajouter les tests de chargement, permissions, cache, migration sur base jetable et restauration ; vérifier le comportement noindex/cache pour les phases protégée et publique. PHP, worker et commandes doivent partager le même environnement applicatif.

Valider séparément les points de sécurité CMS encore ouverts et le traitement des pages, médias et permissions sur la cible. Tester la configuration sur une copie de données approuvée ou synthétique, sans branchement fournisseur ou paiement réel. Une authentification HTTP temporaire ne remplace pas ces contrôles.

## Ne pas déduire

Un cache Symfony compilé ou des images GHCR disponibles ne prouvent ni le succès des migrations sur une base réelle, ni l'accès aux médias ou la sécurité de l'éditeur. Ne pas utiliser `APP_ENV=preprod` en production comme correction rapide : ce serait utiliser des garde-fous et migrations destinés à un autre environnement, sans évaluation de tous leurs effets.
