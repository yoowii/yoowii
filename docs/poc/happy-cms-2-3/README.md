# POC Happy CMS 2.3 — état expérimental

Base : `chore/upgrade-sylius-2-3` au commit `103d59796b53a4c4c56f68ba8ea91e9db103d427`. Le CMS est activé uniquement avec `APP_ENV=happy_poc`. Il n'est pas prêt à être fusionné ni exposé sur Internet. La homepage Sylius reste inchangée.

La publication par le page builder est volontairement désactivée : la version 2.3.5 effectue cette opération par GET sans jeton CSRF. Ce garde-fou ne constitue pas un audit complet du plugin. Le critère principal du POC n'est pas rempli.

- [Compatibilité](compatibilite.md)
- [Installation isolée](installation.md)
- [Architecture et blocs](architecture.md)
- [Tests et performances](tests.md)
- [Sécurité](securite.md)
- [Retour arrière et décision](decision.md)
