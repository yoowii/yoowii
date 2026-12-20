# Candidat Compose pour la production Yoowii

Ce fichier prépare l'issue [infra #15](https://github.com/yoowii/infra-deploy/issues/15) : `yoowii.com` sur le VPS Plesk actuel, avec un projet Compose distinct de la préproduction. Il est proposé pour revue ; aucune ressource, configuration proxy, donnée ou release de production n'est créée par son ajout.

## Différences avec la préproduction

- Projet `yoowii-prod`, volumes propres MySQL, médias Sylius, médias CMS et fichiers Print privés ; pas de volume externe pointant vers la préproduction.
- PHP et Nginx utilisent le même tag `YOOWII_IMAGE_TAG`, fourni par l'opérateur. Ce Compose ne valide pas à lui seul le format ni le digest : le futur déployeur doit exiger et vérifier le SHA applicatif complet et les deux manifestes.
- Port Nginx lié à `127.0.0.1` et explicitement fourni par `YOOWII_PROD_HTTP_PORT` après inventaire ; aucune valeur n'est présumée libre.
- `APP_ENV=prod_cms`, debug désactivé et `DEFAULT_URI=https://yoowii.com` ; les deux DSN Messenger et le transport mail doivent être explicitement renseignés dans un fichier d'environnement de production distinct. Vérifier également l'absence de variables d'environnement shell susceptibles de surcharger le fichier.
- Un overlay candidat `compose.production.worker.yml` reprend le worker préprod avec `APP_ENV=prod_cms` et l’URL de production. Il est opt-in, ses accès fournisseur et mail sont désactivés et sa file doit être explicitement définie. Sa compatibilité et les effets des messages restent à valider avant activation. Les indicateurs Realisaprint et FTP restent désactivés par défaut.

## Limites importantes

L’environnement `prod_cms` ajoute les bundles et routes CMS aux réglages de production, avec des migrations dédiées exigeant une approbation et le nom de la base ciblée. Cette configuration candidate n’a pas encore été exécutée avec PHP, Docker ou MySQL et ne doit pas être installée avant validation isolée. La présence d'un volume CMS ne prouve pas sa disponibilité fonctionnelle ni ses droits.

Le filtrage par authentification HTTP doit être réalisé et testé aux véritables points d'entrée Plesk/Apache/Nginx, y compris les médias et IPv6, avant l'exposition. Les webhooks du prestataire de paiement requièrent un traitement adapté et la vérification des signatures. Ne pas supposer que `.htaccess` protège les requêtes servies directement par Nginx.

`compose.production.yml` n'est pas un déployeur : aucune validation de provenance, sauvegarde, migration, rollback, protection DNS, CI ou contrôle de disponibilité de port n'y est implémenté. Ne jamais utiliser un fichier `.env` ou des volumes de préproduction. Ne pas utiliser `docker compose down -v`, purge de volumes ou `doctrine:schema:update --force`.

## Travaux avant usage

1. Inventorier les domaines et certificats existants, les enregistrements DNS et e-mail, les ports, ressources et volumes sur le VPS ; sauvegarder l'état et vérifier la reprise. Ne rien modifier pendant cet inventaire.
2. Déterminer le port libre, le domaine provisoire si nécessaire, les accès Plesk, les comptes et secrets de production, la base, les files et les médias. Ne jamais copier les clients, commandes, sessions, files ou secrets de préproduction.
3. Ajouter un déployeur et workflow de promotion manuels dédiés à la production, reposant sur des images publiées au même SHA, avec exclusion des autres projets, contrôles et retour arrière testés.
4. Concevoir et tester l'initialisation des données et la migration CMS spécifique. Tester sauvegarde et restauration sur une cible isolée ; vérifier paiements, notifications et fournisseur en simulation.
5. Faire valider les sujets de sécurité et commerce restants avant ouverture publique. L'authentification temporaire ne remplace pas la correction du parcours Prescript.
