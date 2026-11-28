# Tests et performances

| Vérification | Résultat |
| --- | --- |
| Résolution et installation Composer PHP 8.4 | Réussies, sans contournement des contraintes ; aucune validation fonctionnelle déduite |
| Build des assets | Réussi ; thème 184 KiB dans la sortie du build, ce chiffre ne mesure pas la charge réseau réelle |
| Démarrage et routes Symfony `prod` / `happy_poc` | Réussis avant les derniers changements ; configuration des migrations vérifiée ensuite |
| Migration CMS sur MySQL isolé et validation du schéma | Migration déplacée exécutée avec succès sur une seconde base isolée ; validation du schéma réussie sur la première base |
| Tests unitaires de portée du firewall et de blocage de publication | 3 tests, 5 assertions réussis après formatage ECS |
| ECS sur les fichiers ajoutés | Réussi sur les fichiers PHP ajoutés |
| PHPStan sur les classes CMS | Réussi avec la configuration du dépôt ; suite globale non exécutée |
| Requêtes HTTP anonymes vers les routes admin pages et builder | HTTP 302 dans le serveur isolé ; accès authentifié et rôles non vérifiés |
| Création et édition d'une page depuis l'admin, droits et aperçu | Non exécutés |
| Catalogue, panier, checkout, compte, Print, workers, CI et image Docker finale | Non exécutés pour ce POC |
| Paiements sandbox | Non exécutés : prestataires non configurés |
| Nombre de requêtes, N+1, cache et invalidation, LCP/CLS/INP | Non mesurés |

Aucun résultat de performance ne peut être généralisé à la homepage ou à la production à partir de la seule compilation des assets.
