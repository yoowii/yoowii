# Permissions Yoowii des administrateurs

Le formulaire des administrateurs permet aux titulaires de `ROLE_ADMINISTRATION_ACCESS` et `ROLE_YOOWII_ROLE_MANAGER` de gérer les deux permissions `ROLE_HAPPY_CMS_CONTENT_BUILDER` et `ROLE_PRINT_PRODUCTION`. Les autres rôles restent inchangés. Le champ est absent pour les autres utilisateurs et les valeurs non prévues sont rejetées. `ROLE_SUPER_ADMIN` hérite de la permission de gestion. Ce dispositif ne remplace pas un contrôle d'accès complet aux écrans et API Sylius.

Avant livraison, identifier un administrateur de confiance existant et prévoir l'attribution initiale contrôlée de `ROLE_YOOWII_ROLE_MANAGER` par un opérateur : aucun compte existant ne reçoit ce rôle automatiquement. Cette permission permet de modifier les accès CMS et Print ; ne pas l'attribuer à tous les administrateurs. Les droits habituels d'administration et d'API restent gérés par Sylius. Ne jamais rendre `ROLE_SUPER_ADMIN` ou `ROLE_YOOWII_ROLE_MANAGER` attribuables par ce formulaire.

Recette : vérifier l'affichage et l'enregistrement sur un compte de test, la conservation de ses autres rôles, le refus des valeurs non prévues et l'absence du champ pour un administrateur sans droit de gestion ; vérifier en outre l'accès CMS après reconnexion et les refus des comptes non autorisés.
