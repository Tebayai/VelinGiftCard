# Vélin

Cartes cadeaux de luxe, sobres et animées. Projet de portfolio : la marque, les montants et les envois sont fictifs.

Le parcours tient en quatre étapes : choisir un thème (Classique, Noël, Anniversaire), un montant, un destinataire et un ton, puis voir l'aperçu animé de la carte. On l'envoie par e-mail, tout de suite ou à une date choisie, ou on la télécharge en PDF. Le destinataire reçoit un lien vers une page où la carte s'ouvre avec une animation.

## Identité
- Bordeaux foncé, beige et or léger, sans dégradé
- Titres en Cormorant Garamond, interface en Jost
- Charte complète : `guide_de_style_velin.html`

## Prérequis à installer
| Outil | Rôle | Vérification |
|---|---|---|
| PHP 8.4 (extensions `ctype`, `iconv`, `intl`, `mbstring`, `pdo_mysql` ou `pdo_pgsql`, `xml`, `zip`, `gd`) | Exécuter Symfony. `gd` sert à Dompdf pour les images. | `php -v` |
| Composer 2 | Gérer les dépendances PHP | `composer -V` |
| Symfony CLI | Serveur local et vérifications | `symfony check:requirements` |
| Git | Versionner le code | `git --version` |
| Base de données : MariaDB/MySQL ou PostgreSQL (SQLite possible au début) | Stocker les cartes | |
| Mailpit (via Docker ou binaire) | Recevoir les e-mails en local sans rien envoyer | interface sur `localhost:8025` |
| Un éditeur : VS Code avec les extensions PHP Intelephense, Twig et Tailwind CSS IntelliSense | | |

Node.js n'est pas nécessaire : Tailwind est compilé par le bundle Symfony.

> Vérifie les versions compatibles sur symfony.com/releases avant de commencer : Symfony publie une nouvelle LTS régulièrement.

## Création du projet
```bash
symfony new velin --webapp
cd velin
composer require symfonycasts/tailwind-bundle
composer require symfony/uid symfony/http-client symfony/scheduler dompdf/dompdf
composer require --dev symfony/maker-bundle symfony/test-pack
php bin/console tailwind:init
```
Puis :
1. Copier la configuration Tailwind du projet (couleurs, polices, rayons, ombres, animations) dans `tailwind.config.js`.
2. Ajouter le lien Google Fonts (Cormorant Garamond 500, 600 et 500 italique, Jost 400 et 500) dans `templates/base.html.twig`.
3. Configurer `.env.local` : base de données, `MAILER_DSN` (Mailpit), clé de l'API d'IA.
4. Créer la base : `php bin/console doctrine:database:create`, puis la première migration.

## Lancer le projet
```bash
symfony serve -d
php bin/console tailwind:build --watch
php bin/console messenger:consume scheduler_default async -vv   # envois programmés
```

## Documents du projet
- `CLAUDE.md` : règles de conception et de code pour Claude Code
- `guide_de_style_velin.html` : guide de style vivant
- Parcours, écrans, composants et plan de réalisation : voir le dossier `docs/`

## Statut
Maquettage en cours (étape 5 sur 7 terminée).
