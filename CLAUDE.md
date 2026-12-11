# CLAUDE.md : Vélin

Instructions pour Claude Code sur ce dépôt. À lire avant toute modification.

## Projet
Vélin est une marque fictive de cartes cadeaux de luxe (projet de portfolio, formation CDA).
Parcours : thème, montant, destinataire et ton, aperçu animé, envoi par e-mail (immédiat ou programmé) ou PDF.
Le montant est fictif : aucun paiement, aucun compte utilisateur.
Priorité : un rendu visuel très soigné. Le back reste simple.

## Stack
- Symfony 7.4 LTS, PHP 8.3 (Homebrew `php@8.3`), Twig, Doctrine ORM
- Base SQLite (`var/data_dev.db`), suffisante pour ce projet
- Tailwind CSS 3.4 via `symfonycasts/tailwind-bundle` (pas de Node)
- Composants Twig via `symfony/ux-twig-component` (syntaxe `<twig:Button>`)
- AssetMapper + Stimulus pour le JS (stepper, aperçu en direct)
- Mailer, Messenger (transport Doctrine) et Scheduler pour l'envoi programmé
- HttpClient pour l'API d'IA (génération du message)
- Dompdf pour le PDF de la carte

## Règles de design (non négociables)
- **Mobile first** : partir de 320 px, puis `sm:`, `md:`, `lg:`.
- **Tailwind en utilitaires uniquement.** Un CSS personnalisé n'est accepté que s'il est justifié par écrit en commentaire (seul cas actuel : `stroke-dasharray: 1` pour le tracé SVG).
- **Aucun dégradé.** Aplats uniquement.
- **Rayons** : `rounded-champ` (2 px) et `rounded-carte` (4 px). Pas de `rounded-lg`, ni `rounded-full` sauf pastilles du stepper.
- **Couleurs : utiliser les tokens**, jamais de hex dans les templates. Rôles : `bordeaux` (marque, boutons, focus), `bordeaux-profond` (carte, pied de page), `beige-50` (fond), `beige-100` (surfaces), `encre` (texte), `chaud` (texte secondaire), `or-clair` (illustration et texte sur bordeaux), `or-fonce` (texte doré sur fond clair).
- **`or` (#B8924A) est décoratif seulement** : 2,69:1 de contraste, jamais pour du texte ni une bordure porteuse d'information.
- **Polices** : `font-titre` (Cormorant Garamond, graisse 500 minimum, 24 px minimum) et `font-corps` (Jost). Corps de texte 16 px minimum.
- **Animations** : lentes (300 à 700 ms), `ease-velin`, sans rebond. Toujours prévoir `motion-reduce:animate-none` : rien ne doit rester invisible quand l'animation est coupée.
- **Accessibilité AA** : label visible sur chaque champ, focus visible (`focus-visible:ring-2 ring-bordeaux`), erreurs en texte et icône (pas seulement la couleur), cibles tactiles de 44 px minimum, `aria-current="step"` sur l'étape active, stepper dans un `<ol>`.
- **Référence visuelle** : la page `/_styleguide` est le catalogue de référence des composants ;
  toute nouvelle variante s'y ajoute. `Guide_de_style_velin.html` reste figé : c'est la charte de
  marque (couleurs, typographie, formes, principes), elle ne décrit plus l'inventaire des composants.

## Modèle de données : entité `GiftCard`
| Champ | Type | Remarque |
|---|---|---|
| id | int | clé primaire |
| code | string(12), unique | public, non devinable (aléatoire, pas l'id) |
| theme | enum | `classique`, `noel`, `anniversaire` |
| amount | int | en euros, 10 à 500, fictif |
| recipientFirstName | string | |
| recipientEmail | string | validé |
| senderName | string | signature |
| tone | enum | `chaleureux`, `complice`, `solennel` |
| extraDetail | text, nullable | détail libre pour l'IA |
| message | text | généré par l'IA puis éditable |
| status | enum | `draft`, `scheduled`, `sent` |
| sendAt | datetime, nullable | envoi programmé |
| sentAt | datetime, nullable | |
| createdAt | datetime | |

Règles tenues par le code :
- La carte n'est écrite en base **qu'à la fin du tunnel**. Pendant les quatre étapes elle vit
  en session. Il n'existe donc pas de ligne incomplète, et `draft` signifie « enregistrée,
  pas encore envoyée » (par exemple une carte dont on a seulement pris le PDF).
- Les contraintes de validation sont des attributs sur l'entité, réparties en **groupes**,
  un par étape : `GiftCard::STEP_THEME`, `STEP_AMOUNT`, `STEP_RECIPIENT`, `STEP_MESSAGE`.
  Chaque formulaire du tunnel ne valide que son groupe.
- Le groupe `Default` contient `UniqueEntity` sur `code` : le valider interroge la base.
- `status` et les dates changent ensemble, via `scheduleFor()`, `unschedule()` et `markSent()` ;
  pas de setter public, pour qu'un `scheduled` sans date soit impossible.
- Montants prédéfinis : **25, 50, 100 et 200 €**, plus un champ libre de 10 à 500 €
  (écran S2 des wireframes). Message limité à **120 caractères**.

## Routes prévues
- `/` : accueil
- `/creer` : stepper en 4 étapes
- `/creer/confirmation/{code}` : confirmation
- `/carte/{code}` : page publique du destinataire (animation d'ouverture)
- `/carte/{code}/pdf` : PDF A5 paysage, version statique

## Conventions
- Interface et contenu en **français**. Code, noms de classes et commits en **anglais**.
- Un contrôleur fin, la logique dans des services (`src/Service/`).
  Posé à l'étape 2 : `CodeGenerator`. À venir : `MessageGenerator`, `CardMailer`, `CardPdfRenderer`.
- Composants Twig dans `templates/components/`, classe PHP typée dans `src/Twig/Components/`.
  Posés à l'étape 1 : `Button`, `TextField`, `Textarea`, `RadioPills`, `Alert`, `Loader`, `Icon`, `Header`, `Footer`.
  À venir : `Stepper` (étape 3), `GiftCard` et `ThemeCard` (étape 4).
- Les variantes d'un composant sont des enums PHP dans `src/Enum/` (`ButtonVariant`, `AlertVariant`, `IconName`).
  Un `mount()` accepte la forme courte (`variant="primary"`) ; une valeur inconnue lève une erreur.
- Les classes Tailwind restent dans `src/Twig/Components/` ou dans les gabarits, jamais dans `src/Enum/`.
- Catalogue vivant des composants : `/_styleguide` (<http://127.0.0.1:8000/_styleguide> en local).
  Route conditionnée à `env('APP_ENV') !== 'prod'` : visible en dev et en test, 404 en production.
- La clé de l'API d'IA vit dans `.env.local`, jamais dans le dépôt. Prévoir un message de repli si l'API échoue.
- Le texte généré par l'IA est du contenu non fiable : toujours échappé dans Twig.
- Le code d'une carte ne doit jamais être déductible de l'id : `CodeGenerator` tire 12 caractères
  avec `random_int()` dans un alphabet de 30 signes, sans les caractères ambigus (0, 1, I, L, O, U).
  L'unicité est garantie par l'index unique de la colonne, la boucle de reprise n'est qu'un filet.
- Fixtures de démonstration : `symfony console doctrine:fixtures:load`. Leurs codes sont écrits
  en dur pour que les URL de test restent stables ; elles sont validées par un test.

## Commandes utiles
Le `php` du PATH est en 8.2 : **toujours passer par `symfony`**, qui lit `.php-version`
et bascule sur PHP 8.3. Autrement dit `symfony console …`, jamais `php bin/console …`.

```bash
symfony serve -d                                   # serveur local
symfony console tailwind:build --watch             # recompile le CSS
symfony console doctrine:migrations:migrate
symfony console messenger:consume scheduler_default async -vv
symfony php bin/phpunit                            # tests
mailpit                                            # boîte locale, http://localhost:8025
```

## État d'avancement
1. Questions, parcours, écrans et composants : validés
2. Charte graphique et guide de style : validés
3. Configuration Tailwind : validée
4. Installation du projet Symfony et de Tailwind : faite
5. Wireframes : validés (`wireframes_velin.html`)
6. Étape 1 du plan, fondations UI : faite (gabarit de base, 9 composants, styleguide interne)
7. Étape 2 du plan, données : faite (entité `GiftCard`, enums `Theme`/`Tone`/`CardStatus`,
   migration, `CodeGenerator`, `GiftCardRepository`, fixtures, 41 tests)
8. À venir : étape 3, tunnel de création en 4 étapes et composant `Stepper`
