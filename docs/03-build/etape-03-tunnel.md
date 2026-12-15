# Étape 03 : tunnel de création en quatre étapes

**Statut** : fait, tests à lancer sur le Mac · **Lit** : spec §1 à §4, wireframes S1 à S5 et D1, D4

## Contexte
Les étapes 1 (fondations UI) et 2 (données) du plan sont faites et committées. Il n'existe encore
ni route `/creer` ni composant `Stepper`. Le nouveau cycle demande de valider ce plan avant tout
code. Il sera donc copié tel quel dans `docs/03-build/etape-03-tunnel.md` comme premier commit.

Décisions prises avec vous :
- À la fin du tunnel, la carte est **enregistrée** (code, statut `draft` ou `scheduled`), la session
  est vidée et on arrive sur une **confirmation minimale**. L'e-mail viendra à l'étape 5.
- Sans IA, le message est **prérempli par un message de repli** qui dépend du ton et du prénom.
  Il reste modifiable et resservira de repli quand l'API échouera.
- **Les tests sont lancés sur votre Mac** : ici, il n'y a ni PHP 8.3 avec `pdo_sqlite`, ni
  `vendor/`. J'écris les tests sans pouvoir les exécuter.

## Objectif
Parcourir les 4 étapes (thème, montant, destinataire, aperçu et envoi), avec la carte conservée en
session et un stepper vertical sur mobile, horizontal sur desktop. On doit pouvoir modifier une étape
déjà validée, voir un aperçu en direct sur desktop, et l'étape active doit défiler à l'écran.

## Conception
- **Une URL par étape** : `/creer/theme`, `/creer/montant`, `/creer/destinataire`, `/creer/apercu`.
  `/creer` redirige vers la première étape incomplète. Si on vise une étape alors qu'une étape
  précédente est incomplète, on est redirigé vers celle-ci. Ce choix permet le bouton « Retour »
  du navigateur, le fonctionnement sans JavaScript et des tests simples. La spec §1 est mise à jour.
- **Étape incomplète = groupe de validation en échec.** On n'ajoute pas d'indicateur « fait » : on
  valide le brouillon avec les groupes `STEP_*`, dans l'ordre. C'est ce que permet déjà
  `GiftCard` (src/Entity/GiftCard.php).
- **Session** : `CardDraft` stocke un tableau de valeurs simples (pas l'entité sérialisée). Il
  reconstruit une `GiftCard` à chaque requête : `card(string $code = '')`. Le vrai code
  (`CodeGenerator::generate()`, src/Service/CodeGenerator.php) n'est tiré qu'à la fin.
- **Formulaires Symfony**, un par étape, `data_class: GiftCard`, `validation_groups` = le groupe de
  l'étape. Les champs non mappés passent par un écouteur `FormEvents::SUBMIT` :
  - montant : le choix prédéfini ou « Autre montant », qui l'emporte s'il est rempli ;
  - mode d'envoi, date et heure : on appelle `scheduleFor()` ou `unschedule()`, sans setter.
  Les erreurs de l'entité sont replacées sur les bons champs avec `error_mapping`.
- **Rendu** avec les composants existants (`TextField`, `Textarea`, `RadioPills`, `Alert`,
  `Button`). On leur passe `vars.full_name`, `vars.id`, `vars.value` et la première erreur, puis
  `form_rest` pour le jeton CSRF. En cas d'erreur, un résumé `Alert` s'affiche en haut, avec des
  liens vers les champs (écran S3).
- **Turbo est actif** : `render()` avec le formulaire renvoie un 422 si la saisie est invalide, et
  une redirection 303 si elle est valide.
- **Heure de Paris** : la date et l'heure saisies sont lues en `Europe/Paris`, puis converties dans le
  fuseau par défaut de PHP avant l'enregistrement, pour rester cohérent avec `findDueForSending()`.

## Fichiers modifiés
| Fichier | Action | Pourquoi |
|---|---|---|
| `docs/03-build/etape-03-tunnel.md` | création | ce plan, versionné |
| `src/Enum/TunnelStep.php` | création | 4 cas : slug, libellé, numéro, groupe de validation, suivant et précédent |
| `src/Service/CardDraft.php` | création | lecture et écriture en session, `card()`, `firstIncompleteStep()`, `clear()` |
| `src/Service/FallbackMessage.php` | création | message par ton, 120 caractères au plus (une variante sans le prénom si le prénom est trop long) |
| `src/Service/CardCreator.php` | création | fin du tunnel : code, `persist`, `flush`, vidage du brouillon |
| `src/Form/{Theme,Amount,Recipient,Message}StepType.php` | création | un formulaire par étape |
| `src/Controller/CreateController.php` | création | fin : `/creer`, `/creer/{step}`, `/creer/confirmation/{code}` |
| `src/Twig/Components/Stepper.php` + gabarit | création | `<ol>` vertical (contenu de l'étape active dans son `<li>`) et `<nav>` horizontal à partir de `md:` |
| `src/Twig/Components/ThemeCard.php` + gabarit | création | carte radio avec le badge « Choisi » ; zone d'illustration vide, motifs SVG à l'étape 4 |
| `src/Enum/Theme.php` | modification | ajout de `description()` (« Monogramme et laurier, pour toute occasion. »…) |
| `templates/create/{step,confirmation,_preview}.html.twig` | création | page d'étape, confirmation S5, aperçu provisoire (remplacé par `GiftCard` à l'étape 4) |
| `assets/controllers/{stepper,amount,send_mode,card_preview}_controller.js` | création | défilement et focus, synchronisation du montant, champs date et heure, aperçu en direct |
| `templates/home/index.html.twig` | modification | bouton « Créer une carte » vers `/creer` (l'accueil final viendra à l'étape 7) |
| `templates/styleguide/index.html.twig` | modification | sections Stepper (3 états) et ThemeCard |
| `tests/…` | création | voir « Preuve » |
| `docs/02-design/spec.md`, `docs/04-test/strategie-de-tests.md`, `docs/03-build/plan-de-realisation.md`, `CLAUDE.md`, `README.md` | modification | routes par étape, décision D6, avancement, composants posés |

## Ordre des travaux
1. Committer ce plan dans `docs/03-build/etape-03-tunnel.md`.
2. `TunnelStep`, `FallbackMessage`, `CardDraft`, `CardCreator`, avec leurs tests unitaires.
3. Les quatre formulaires et `CreateController`, avec des pages sans habillage. Tests fonctionnels.
4. Composants `Stepper` et `ThemeCard`, ajoutés au styleguide (skill `velin-design`).
5. Habillage des 4 étapes et de la confirmation selon S1 à S5, D1 et D4, mobile d'abord.
6. Contrôleurs Stimulus : amélioration progressive, tout fonctionne sans JavaScript.
7. Mise à jour de la documentation, puis relecture selon `REVIEW.md`.

## Écarts au plan
Constatés pendant la réalisation, consignés ici comme le demande le cycle :
- **`RadioPills` a reçu un état d'erreur** (`id`, `error`) : le ton et le montant en avaient
  besoin. La variante est ajoutée au styleguide.
- **`FormErrorExtension`** (`src/Twig/`) : deux fonctions Twig, `first_error()` et
  `error_summary()`, pour passer les erreurs des formulaires Symfony aux composants sans
  logique dans les gabarits.
- **`StepperOrientation`** (`src/Enum/`) : les deux formes du stepper sont une variante du même
  composant, selon la convention des enums de variantes.
- **Pastille de l'étape active cerclée de bordeaux**, et non d'or comme dans le wireframe D1 :
  la charte interdit `or` pour une bordure porteuse d'information. Même chose pour le
  soulignement de l'étape active dans la barre horizontale.
- **Cadre des cartes de thème en `border-bordure` plein** (3,75:1) plutôt qu'à 50 % : contraste
  des composants d'interface (WCAG 1.4.11).
- **`default_locale: fr`** : les messages intégrés de Symfony (jeton CSRF, saisie illisible)
  s'affichent en français.
- **Confirmation** : « Votre carte est prête », et non « Votre carte est partie » (S5) : l'e-mail
  n'est pas encore branché, le texte ne promet pas un envoi qui n'a pas lieu.

## Risques
- **Stepper sur deux mises en page** : sur mobile, le formulaire est dans le `<li>` actif. Sur
  desktop, le stepper est une `<nav>` horizontale au-dessus du contenu. La solution : un `<ol>`
  horizontal `hidden md:block`, et dans l'`<ol>` vertical, les étapes inactives sont en `md:hidden`.
  Une seule liste complète est donc exposée à chaque largeur. Point à vérifier au lecteur d'écran
  (deux `aria-current="step"` dans le DOM sur desktop). On écarte `display: contents`, qui fait
  perdre leur rôle aux `<li>` dans certains navigateurs.
- **Jamais rien d'invisible sans JS** : les champs date et heure sont visibles par défaut, et le
  JavaScript les masque seulement quand « Maintenant » est choisi.
- **Turbo et défilement** : Turbo remonte en haut de page à chaque rendu. Le contrôleur `stepper`
  fait défiler jusqu'à l'étape active et lui donne le focus, en défilement instantané si le
  mouvement est réduit.
- **Fuseau horaire** de l'envoi programmé (voir Conception).
- **Incohérence relevée** : `Theme::illustrationLabel()` (« filets entrelacés ») ne correspond pas
  aux wireframes (« monogramme et laurier »). À aligner à l'étape 4, avec les motifs.
- **Tests non exécutés ici** : des écarts peuvent apparaître sur votre Mac (dépréciations bloquantes
  avec `failOnDeprecation`). Je corrigerai à partir de votre retour.

## Solutions écartées
- **Une seule URL `/creer` avec l'étape en session** : le bouton « Retour » du navigateur casse et
  les tests sont plus lourds.
- **Entité sérialisée en session** : fragile si la classe change, et elle nécessiterait un code
  dès le départ.
- **Symfony UX LiveComponent pour l'aperçu** : une dépendance de plus, alors qu'un petit contrôleur
  Stimulus suffit.

## Preuve
Tests (`symfony php bin/phpunit`, sur votre Mac) :
- `tests/Enum/TunnelStepTest.php` : ordre, slugs, étapes suivante et précédente.
- `tests/Service/FallbackMessageTest.php` : un message par ton, 120 caractères au plus même avec un
  prénom de 80 caractères.
- `tests/Service/CardDraftTest.php` : aller-retour en session, `firstIncompleteStep()`, `clear()`.
- `tests/Controller/CreateControllerTest.php` (schéma recréé comme dans `GiftCardRepositoryTest`) :
  - `/creer` redirige vers `/creer/theme` ;
  - une étape non atteinte redirige vers la première incomplète ;
  - parcours complet en envoi immédiat : une carte en base (statut `draft`, code de 12 caractères),
    session vidée, confirmation en 200 ;
  - envoi programmé : dans le futur, statut `scheduled` ; dans le passé, 422 avec l'erreur ;
  - autre montant de 75 accepté, de 600 refusé (422) ;
  - destinataire invalide : 422, résumé d'erreurs, rien en base ;
  - aucune ligne en base avant la dernière étape ;
  - « Modifier » le thème depuis l'étape 3 ramène à l'étape 3 ;
  - message de repli prérempli à l'étape 4 ;
  - confirmation d'un code inconnu : 404.
- `StyleguideControllerTest` existant : Stepper et ThemeCard s'affichent, chaque champ a un label.

Vérifications manuelles (sur votre Mac, `symfony serve -d`) : parcours à 320 px et à 1100 px, au
clavier seul, sans JavaScript, avec le mouvement réduit, et au lecteur d'écran (stepper annoncé,
erreurs lues).
