# Décision et retour arrière

Décision : poursuivre uniquement en environnement isolé. La résolution Composer et le schéma montrent une faisabilité technique initiale ; le critère de publication sûre et les fonctions métier ne sont pas démontrés. Ne pas fusionner ni déployer ce POC en l'état.

Pour revenir à l'application existante, arrêter l'environnement de POC et utiliser la branche de référence sans `APP_ENV=happy_poc` ; la homepage actuelle n'a pas été remplacée. La migration de POC est irréversible par conception. Conserver base et médias de test tant qu'ils sont utiles ; leur suppression éventuelle relève d'une action séparée et explicite. Avant toute future migration réelle, définir une sauvegarde restaurable, tester sa restauration et préparer un rollback du code et des données sur une copie.
