# Happy CMS — environnement local isolé

> Archive historique : le bac à sable décrit ci-dessous a été retiré après copie de ses données vers le local standard. Utiliser [l'environnement local actuel](local-compose.md), pas les commandes historiques ci-dessous.

Dans le dépôt principal, `compose.happy-local.yml` utilise le projet Docker `yoowii-happy-local`, le code monté depuis le dépôt et des volumes dédiés. Il expose uniquement `127.0.0.1:18086`. Le mode `preprod` est en debug pour faciliter le développement local ; ne pas exposer cet environnement. L'image PHP locale existante `yoowii-pr70-oembed-php:local` est utilisée par défaut ; `YOOWII_HAPPY_LOCAL_PHP_IMAGE` permet d'indiquer une image PHP compatible différente. Les dépendances du dépôt doivent correspondre à `composer.lock`.

L'environnement a été initialisé avec des données de démonstration dans la base dédiée `yoowii_happy_local`. Pour le redémarrer sans réinitialiser ses données :

```sh
cd ~/apps/yoowii/yoowii
docker compose -p yoowii-happy-local -f compose.happy-local.yml up -d --no-build
docker compose -p yoowii-happy-local -f compose.happy-local.yml logs -f php nginx
```

La boutique est sur http://localhost:18086/ et l'administration sur http://localhost:18086/admin/login. Le compte de démonstration `sylius` / `sylius` a reçu le rôle CMS dans cette base locale uniquement. Les pages sont sur http://localhost:18086/admin/pages/ et les médias sur http://localhost:18086/admin/happy-cms-media/medias/. Les identifiants de démonstration ne doivent jamais être utilisés sur une instance accessible publiquement.

La première initialisation déjà effectuée a utilisé `sylius:install -s default -n` sur la base nouvellement créée et vide, ainsi que l'attribution du rôle CMS au compte de démonstration. **Ne pas relancer cette installation sur une base contenant des données : les fixtures effacent les données.** Les volumes `yoowii-happy-local_mysql_data` et `yoowii-happy-local_happy_media` sont conservés entre les redémarrages. Ne pas utiliser `down -v`. Le volume média a été attribué à l'utilisateur 1000:1000, correspondant à ce dépôt ; les variables `YOOWII_HAPPY_LOCAL_UID` et `YOOWII_HAPPY_LOCAL_GID` permettent d'adapter le service PHP pour un autre utilisateur.

La boutique, l'écran de connexion et les listes de pages et de médias ont répondu en HTTP après connexion ; le parcours complet des blocs et la lecture d'un fournisseur oEmbed réel dans le navigateur restent à vérifier. Les tests d'intégration utilisent une autre base MySQL jetable et des réponses réseau simulées.
