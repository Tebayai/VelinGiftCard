# Déploiement : Vélin

**Statut** : à venir (étape 11 du plan). Ce document fixe ce qui doit être vrai avant la mise en
ligne ; il sera complété quand l'hébergement sera choisi (décision D5 de la spec).

## Avant de fusionner un changement
1. La suite de tests passe (`symfony php bin/phpunit`).
2. Le changement est relu selon [`REVIEW.md`](../../REVIEW.md) : bugs, sécurité, conformité.
3. Claude ne valide pas son propre code : la décision de fusionner revient à un humain.

## Avant la mise en ligne
- [ ] Décision D4 (abus du formulaire public) prise et appliquée.
- [ ] Décision D5 (hébergement) prise.
- [ ] `APP_ENV=prod`, `APP_SECRET` propre à la production.
- [ ] Variables d'environnement sur le serveur, jamais dans le dépôt : `MAILER_DSN`, `AI_API_KEY`.
- [ ] `/_styleguide` répond 404 en production.
- [ ] Migrations jouées : `symfony console doctrine:migrations:migrate`.
- [ ] Transports Messenger créés : `symfony console messenger:setup-transports`.
- [ ] Worker du Scheduler lancé en continu, ou cron qui le relance.
- [ ] CSS compilé pour la production : `symfony console tailwind:build --minify`.
- [ ] HTTPS actif.
- [ ] E-mail de production testé, de bout en bout (envoi immédiat et programmé).
- [ ] Message de repli vérifié avec une clé d'IA vide.

## Retour arrière
À définir avec l'hébergement : comment revenir à la version précédente, et comment annuler une
migration (`doctrine:migrations:migrate prev`). À tester avant la première mise en ligne.
