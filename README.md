# Vélin

Cartes cadeaux de luxe, sobres et animées. Projet de portfolio : la marque, les montants et les envois sont fictifs.

Le parcours tient en quatre étapes : choisir un thème (Classique, Noël, Anniversaire), un montant, un destinataire et un ton, puis voir l'aperçu animé de la carte. On l'envoie par e-mail, tout de suite ou à une date choisie, ou on la télécharge en PDF. Le destinataire reçoit un lien vers une page où la carte s'ouvre avec une animation.

## Identité
- Bordeaux foncé, beige et or léger, sans dégradé
- Titres en Cormorant Garamond, interface en Jost
- Charte complète : `Guide_de_style_velin.html`

## Stack installée
| Brique | Version | Remarque |
|---|---|---|
| PHP | 8.3 (Homebrew `php@8.3`) | épinglé par `.php-version` |
| Symfony | 7.4 LTS | squelette `--webapp`, à la racine du dépôt |
| Base de données | SQLite | `var/data_dev.db`, aucun serveur à lancer |
| Tailwind CSS | 3.4.19 | binaire autonome, **pas de Node** |
| Composants | `symfony/ux-twig-component` | syntaxe `<twig:Button>` |
| E-mail | Mailpit | SMTP `localhost:1025`, interface `localhost:8025` |
| PDF | Dompdf 3 | carte A5 paysage |

Le `php` du PATH système est en 8.2. **Toutes les commandes passent par `symfony`**,
qui lit `.php-version` et bascule sur 8.3 : `symfony console …` et non `php bin/console …`.

## Démarrer
```bash
symfony serve -d                          # http://127.0.0.1:8000
symfony console tailwind:build --watch    # recompile le CSS à chaque changement
mailpit                                   # boîte de réception locale
```

Envois programmés (à lancer quand le Scheduler sera alimenté) :
```bash
symfony console messenger:consume scheduler_default async -vv
```

Arrêter le serveur : `symfony server:stop`.

## Configuration locale
`.env` contient les valeurs par défaut et est versionné : **aucun secret dedans**.
Les vraies valeurs vont dans `.env.local`, qui n'est jamais versionné :

```dotenv
MAILER_DSN=smtp://localhost:1025
AI_API_KEY="…"
```

Si `AI_API_KEY` est vide, le service de génération du message bascule sur son
message de repli : l'application reste utilisable sans clé.

## Base de données
```bash
symfony console doctrine:migrations:diff      # après une modification d'entité
symfony console doctrine:migrations:migrate
```
La table `messenger_messages` est déjà créée. Pour repartir de zéro :
supprimer `var/data_dev.db`, puis rejouer les migrations et
`symfony console messenger:setup-transports`.

## Tests
```bash
symfony php bin/phpunit
```

## Où se trouve quoi
| Chemin | Contenu |
|---|---|
| `tailwind.config.js` | tokens Vélin (couleurs, polices, rayons, ombres, animations) |
| `assets/styles/app.css` | directives Tailwind + le seul CSS personnalisé, justifié en commentaire |
| `templates/base.html.twig` | gabarit : langue, polices, lien d'évitement |
| `templates/components/` | composants Twig réutilisables |
| `config/packages/symfonycasts_tailwind.yaml` | version du binaire Tailwind |

`tailwind.config.js` et `Guide_de_style_velin.html` doivent rester synchronisés :
la charte est la source de vérité, toute nouvelle variante de composant s'y ajoute.

## Documents du projet
- `CLAUDE.md` : règles de conception et de code
- `Guide_de_style_velin.html` : guide de style vivant

## Statut
Projet installé et Tailwind opérationnel. Prochaine étape : les wireframes,
puis les composants Twig et le stepper.
