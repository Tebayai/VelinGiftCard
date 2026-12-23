# Vélin

Cartes cadeaux de luxe, sobres et animées. Projet de portfolio : la marque, les montants et les envois sont fictifs.

Le parcours tient en quatre étapes : choisir un thème (Classique, Noël, Anniversaire), un montant, un destinataire et un ton, puis voir l'aperçu animé de la carte. On l'envoie par e-mail, tout de suite ou à une date choisie, ou on la télécharge en PDF. Le destinataire reçoit un lien vers une page où la carte s'ouvre avec une animation.

## Identité
- Bordeaux foncé, beige et or léger, sans dégradé
- Titres en Cormorant Garamond, interface en Jost
- Charte de marque : `docs/02-design/Guide_de_style_velin.html` — composants : <http://127.0.0.1:8000/_styleguide>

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

Envoi des cartes, immédiat comme programmé : **rien ne part sans ce worker**.
```bash
symfony console messenger:consume scheduler_default async -vv
```
`scheduler_default` est l'horloge (elle regarde chaque minute les cartes dues),
`async` la file des envois.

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
symfony console doctrine:fixtures:load        # jeu de démonstration (vide la base)
```
La table `messenger_messages` fait partie des migrations : pour repartir de zéro,
supprimer `var/data_dev.db` puis rejouer les migrations et les fixtures.

Les fixtures posent six cartes couvrant les trois thèmes et les trois statuts, avec des
codes stables : `/carte/K7M2QX9TPA4B` (classique, envoyée), `/carte/3F8NRTVW2HJK` (Noël,
programmée au 25 décembre), `/carte/9QZD4MXCB7NP` (anniversaire, programmée dans dix
minutes, pour voir un envoi partir).

## Tests et qualité
```bash
symfony composer qualite     # tout : style, analyse statique, lint Twig et conteneur, tests
symfony php bin/phpunit      # la suite seule
symfony composer stan        # l'analyse statique seule
symfony composer fix         # applique les corrections de style
```
`composer` passe par `symfony` comme le reste : le `php` du PATH est en 8.2, les dépendances
exigent 8.3.

243 tests, 1874 assertions. PHPStan tourne au **niveau max** sur `src/` et `tests/`, sans
fichier de baseline : le projet compte deux `@phpstan-ignore`, chacun justifié sur sa ligne.
Le style est tenu par PHP CS Fixer (`@Symfony`, `@PHP83Migration`, `declare(strict_types=1)`).

## Où se trouve quoi
| Chemin | Contenu |
|---|---|
| `tailwind.config.js` | tokens Vélin (couleurs, polices, rayons, ombres, animations) |
| `assets/styles/app.css` | directives Tailwind + le seul CSS personnalisé, justifié en commentaire |
| `templates/base.html.twig` | gabarit : langue, polices, lien d'évitement |
| `templates/components/` | gabarits des composants Twig |
| `src/Twig/Components/` | classes PHP des composants (propriétés typées) |
| `src/Entity/GiftCard.php` | la carte cadeau : champs, contraintes groupées par étape, transitions de statut |
| `src/Repository/` | requêtes, dont `findDueForSending()` pour l'envoi programmé |
| `src/Controller/CreateController.php` | le tunnel : une URL par étape, confirmation |
| `src/Form/` | un formulaire par étape du tunnel |
| `src/Service/` | logique métier (`CodeGenerator`, `CardDraft`, `MessageGenerator`, `FallbackMessage`, `CardCreator`, `CardMailer`, `CardSender`, `CardPdfRenderer`) |
| `src/Message/`, `src/MessageHandler/` | l'envoi asynchrone : `SendCardEmail` (une carte) et `SendDueCards` (le balayage) |
| `src/Schedule.php` | l'horloge : balayage des cartes dues toutes les minutes |
| `templates/email/` | l'e-mail du destinataire : tables, styles en ligne, un PNG par thème |
| `templates/pdf/` | la carte en PDF : A5 paysage, table en millimètres |
| `templates/error/layout.html.twig` | silhouette commune aux pages d'erreur ; les gabarits servis sont dans `templates/bundles/TwigBundle/Exception/` |
| `public/` | fichiers servis tels quels : `robots.txt`, favicons, `og-image.png` |
| `assets/images/motifs/` | un PNG par thème, pour l'e-mail et le PDF |
| `assets/fonts/` | les polices embarquées dans le PDF (licence OFL, voir son README) |
| `src/DataFixtures/` | jeu de démonstration |
| `src/Enum/` | énumérations : variantes de composants et valeurs du modèle (`Theme`, `Tone`, `CardStatus`, `TunnelStep`) |
| `/_styleguide` | catalogue de référence des composants, 404 en production |
| `config/packages/symfonycasts_tailwind.yaml` | version du binaire Tailwind |

`tailwind.config.js` reprend les tokens de `docs/02-design/Guide_de_style_velin.html` : la charte reste la
source de vérité pour les couleurs, la typographie et les formes. Pour les composants, c'est
`/_styleguide` qui fait référence, parce qu'il est rendu par le code lui-même ; toute nouvelle
variante s'y ajoute.

## Documents du projet
La documentation suit le cycle AI-native SDLC (Plan, Design, Build, Test, Deploy, Maintain) :
chaque étape laisse un document versionné que la suivante lit. Point d'entrée : [`docs/README.md`](docs/README.md).

| Document | Rôle |
|---|---|
| [`docs/01-plan/intent.md`](docs/01-plan/intent.md) | intention : problème, utilisateurs, contraintes |
| [`docs/02-design/spec.md`](docs/02-design/spec.md) | spécification : parcours, modèle de données, routes, décisions |
| [`docs/02-design/Guide_de_style_velin.html`](docs/02-design/Guide_de_style_velin.html) | charte de marque (couleurs, typographie, formes) |
| [`docs/02-design/wireframes_velin.html`](docs/02-design/wireframes_velin.html) | wireframes des écrans |
| [`docs/03-build/plan-de-realisation.md`](docs/03-build/plan-de-realisation.md) | étapes, jalons, avancement |
| [`docs/04-test/strategie-de-tests.md`](docs/04-test/strategie-de-tests.md) | ce qui est testé et comment |
| [`docs/05-deploy/deploiement.md`](docs/05-deploy/deploiement.md) | liste de contrôle de mise en ligne |
| [`docs/06-maintain/maintenance.md`](docs/06-maintain/maintenance.md) | surveillance et retour au début du cycle |
| [`CLAUDE.md`](CLAUDE.md) | contexte de Claude Code (commandes, conventions, pièges) |
| [`REVIEW.md`](REVIEW.md) | politique de relecture |
| [`.claude/skills/velin-design/`](.claude/skills/velin-design/SKILL.md) | règles de design appliquées par Claude |

## Statut
Étape 1 terminée : gabarit de base, neuf composants Twig (`Button`, `TextField`,
`Textarea`, `RadioPills`, `Alert`, `Loader`, `Icon`, `Header`, `Footer`) et le
styleguide interne.

Étape 2 terminée : entité `GiftCard` avec ses contraintes groupées par étape du tunnel,
enums `Theme`, `Tone` et `CardStatus`, migration, `CodeGenerator` (code public de douze
caractères, non devinable), `GiftCardRepository` et fixtures de démonstration.

Étape 3 terminée : le tunnel de création en quatre étapes (<http://127.0.0.1:8000/creer>),
carte conservée en session, un formulaire par étape, composants `Stepper` et `ThemeCard`,
aperçu en direct sur grand écran, enregistrement en fin de tunnel et confirmation.
Le message est prérempli par un texte de repli tant que l'IA n'est pas branchée.

Étape 4 terminée : la carte animée. Composant `GiftCard` et ses trois motifs SVG
(`CardMotif`), animation de tracé coupée par `prefers-reduced-motion`, page du
destinataire <http://127.0.0.1:8000/carte/K7M2QX9TPA4B> (fermée, puis ouverte avec
`?ouverte=1`) et page 404 au ton de la marque.

Étape 5 terminée : l'envoi. E-mail en tables avec un PNG par thème, envoi par Messenger,
envoi programmé par le Scheduler, page de confirmation qui dit l'état réel de la carte.
Un envoi immédiat est un envoi programmé à l'instant même : la base porte l'intention,
le worker fait partir l'e-mail et marque la carte envoyée.

Étape 6 terminée : le PDF. `/carte/K7M2QX9TPA4B/pdf` rend la carte en A5 paysage, une page,
avec les polices de la marque embarquées. Il se télécharge depuis la page du destinataire, la
page de confirmation, et depuis la dernière étape du tunnel, qui enregistre alors la carte sans
l'envoyer.

Étape 7 terminée : l'accueil et les finitions. La page d'accueil tient la promesse, un seul
bouton et la carte en démonstration ; métadonnées de partage (`og:image` générique, jamais une
carte réelle), favicons, `robots.txt`, page d'erreur générique au ton de la marque, tunnel et
confirmation hors des index. La barre d'actions du tunnel ne coupe plus son libellé sur mobile.

Étape 8 terminée : le message écrit par l'IA. `MessageGenerator` appelle l'API au moment où
l'on arrive sur l'aperçu, avec le prénom, le ton et le détail facultatif — jamais l'adresse
e-mail ni le nom de l'expéditeur. Toute panne se termine par un message de repli, annoncé dans
la page, et « Régénérer le message » est plafonné par brouillon. Sans clé dans `.env.local`,
l'application fonctionne exactement pareil, avec le repli.

Étape 9 terminée : l'accessibilité et le responsive. Treize pages et états passés au crible —
structure, contrastes calculés sur les couleurs réellement rendues, clavier, mouvement réduit,
espacement du texte, rendus de 320 à 1280 px. Quatre correctifs, dont un sérieux : un élément
porté `hidden` mais aussi `flex` restait affiché, et un bloc en `role="status"` s'annonçait
sans raison. L'audit complet, avec ce qui reste à faire, est dans
[`docs/04-test/audit-accessibilite.md`](docs/04-test/audit-accessibilite.md) ; les règles de
structure sont tenues par `tests/Controller/AccessibilityTest.php`. La passe au lecteur
d'écran reste à faire par une personne.

Étape 10 terminée : le pied de page et la densité des écrans. Le pied de page porte
désormais trois blocs et mène à deux pages neuves — [`/a-propos`](http://127.0.0.1:8000/a-propos),
qui dit ce qui est fictif, ce que le site enregistre et ce qui part vers l'IA, et
[`/accessibilite`](http://127.0.0.1:8000/accessibilite), la déclaration tirée de l'audit, qui
nomme aussi ce qui n'est pas conforme. Sur la carte reçue, il se réduit à la marque et à la
mention. À la dernière étape du tunnel, la carte rejoint la colonne de droite : la grille
réservait jusque-là une piste de 380 px qu'elle ne remplissait pas.

Prochaine étape : les tests et la qualité (PHPStan, PHP CS Fixer).

Pour voir les composants : `symfony serve -d` puis <http://127.0.0.1:8000/_styleguide>.
