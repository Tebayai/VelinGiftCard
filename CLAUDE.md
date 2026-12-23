# CLAUDE.md : Vélin

Contexte lu par Claude Code à chaque session. Le détail vit dans [`docs/`](docs/README.md).

## Projet
Vélin est une marque fictive de cartes cadeaux de luxe (projet de portfolio, formation CDA).
Parcours : thème, montant, destinataire et ton, aperçu animé, envoi par e-mail (immédiat ou
programmé) ou PDF. Montant fictif : ni paiement ni compte. Priorité au rendu visuel ; le back
reste simple.

## Cycle de travail (AI-native SDLC)
Chaque étape laisse un document versionné ; l'étape suivante commence par le lire.

| Étape | Document |
|---|---|
| 01 Plan | `docs/01-plan/intent.md` : pourquoi, pour qui, contraintes |
| 02 Design | `docs/02-design/spec.md` : parcours, modèle de données, routes, décisions ; charte et wireframes à côté |
| 03 Build | `docs/03-build/plan-de-realisation.md` + `etape-NN-sujet.md` par étape |
| 04 Test | `docs/04-test/strategie-de-tests.md` |
| 05 Deploy | `docs/05-deploy/deploiement.md`, `REVIEW.md` |
| 06 Maintain | `docs/06-maintain/maintenance.md` |

**Avant de coder une étape du plan** : lire la spec, écrire en mode plan
`docs/03-build/etape-NN-sujet.md` depuis `modele-plan-etape.md`, le faire valider. Pas de code
avant. Si le code s'écarte du plan, mettre le plan à jour dans le même commit.

## Commandes
Le `php` du PATH est en 8.2 : **toujours passer par `symfony`** (lit `.php-version`, PHP 8.3).

```bash
symfony serve -d                                   # serveur local
symfony console tailwind:build --watch             # recompile le CSS
symfony console doctrine:migrations:migrate
symfony console doctrine:fixtures:load             # démo, codes stables
symfony console messenger:consume scheduler_default async -vv
symfony php bin/phpunit                            # tests
symfony composer qualite                           # style, PHPStan, lint, tests
symfony composer stan                              # l'analyse seule, plus rapide
symfony composer fix                               # applique le style
mailpit                                            # http://localhost:8025
```

**Vérifier son travail** : une tâche n'est finie que si `symfony composer qualite` passe —
PHP CS Fixer, PHPStan au niveau max, `lint:twig`, `lint:container`, PHPUnit. Si un test
échoue, corriger le code, pas le test. Un bug commence par un test qui échoue.
`composer` aussi passe par `symfony` : lancé seul, il refuse de démarrer en PHP 8.2.

## Stack
Symfony 7.4 LTS, PHP 8.3, Twig, Doctrine ORM, SQLite (`var/data_dev.db`). Tailwind 3.4 via
`symfonycasts/tailwind-bundle` (pas de Node). `symfony/ux-twig-component` (`<twig:Button>`).
AssetMapper + Stimulus. Mailer, Messenger (transport Doctrine), Scheduler. HttpClient pour l'IA.
Dompdf pour le PDF.

## Architecture
- Contrôleurs fins, logique dans `src/Service/` : `CodeGenerator`, `CardDraft` (brouillon en
  session), `FallbackMessage`, `CardCreator` (écriture en fin de tunnel), `CardMailer` (construit
  et envoie l'e-mail, marque la carte), `CardSender` (demande l'envoi immédiat) posés ; à venir
  `MessageGenerator`. `CardPdfRenderer` (le PDF) est posé.
- Tunnel : `CreateController`, une URL par étape (`/creer/{etape}`, enum `TunnelStep`), un
  formulaire par étape dans `src/Form/`, rendu par nos composants via `first_error()` et
  `error_summary()` (`src/Twig/FormErrorExtension.php`), jamais par `form_row()`.
- Composants : gabarit dans `templates/components/`, classe typée dans `src/Twig/Components/`,
  variantes en enums dans `src/Enum/`. Catalogue vivant : `/_styleguide` (404 en production).
- Carte : `GiftCard` reçoit des **valeurs simples**, jamais l'entité (l'aperçu du tunnel n'a
  qu'un brouillon aux champs vides). `CardMotif` porte les 3 motifs, repris de la charte.
  `/carte/{code}` est fermée par défaut, ouverte avec `?ouverte=1` ; la page ne change aucun état.
- Envoi : un seul chemin. « Maintenant » = **programmé à l'instant même** (décision D9), puis
  `SendCardEmail` en file ; « Programmer » laisse `Schedule` (toutes les minutes, `SendDueCards`)
  ramasser les cartes dues. `SendCardEmailHandler` est le seul à envoyer, et il est idempotent.
  Rien ne part sans `messenger:consume scheduler_default async`.
- E-mail (`templates/email/`) : tables, styles en ligne, hex de la charte posés une fois en tête
  du gabarit, Georgia au lieu de Cormorant. Un PNG par thème dans `assets/images/motifs/`,
  fabriqué depuis `CardMotif` par la commande en tête du gabarit, attaché en `cid:`.
- PDF (`templates/pdf/`) : A5 paysage, une page, table et largeurs **en millimètres**. Dompdf
  rapporte un `width: 100%` de table à la page et n'étire pas une table : largeurs et hauteurs
  en dur. Le fond pleine page est hors flux (`position: absolute`, `z-index: -1`), sinon il
  déborde sur une deuxième feuille. Polices de la charte dans `assets/fonts/` (OFL).
  Le PDF n'est pas accessible (Dompdf ne balise pas) : c'est la page HTML qui l'est.
- Message par l'IA : `MessageGenerator` écrit la dédicace **à l'arrivée sur `/creer/apercu`**
  et l'enregistre dans le brouillon ; un seul point d'appel. « Régénérer » efface et redirige,
  il n'appelle rien lui-même. Le service ne lève jamais : clé absente, panne, refus ou texte
  hors bornes finissent sur `FallbackMessage`, et l'échec s'annonce dans la page. Plafond de
  régénérations par brouillon (`CardDraft::MAX_REGENERATIONS`) : chaque clic est payant.
- Pied de page : trois blocs (marque, « Le site », « Le projet ») et la mention « marque
  fictive », sur toutes les pages. `:compact="true"` sur `/carte/{code}` seulement. Les deux
  repères sont nommés par `aria-label`, jamais par `aria-labelledby` : le styleguide rend un
  second pied de page, et l'identifiant ne serait plus unique.
- Pages de texte : `/a-propos` et `/accessibilite` (`StaticPageController`, silhouette
  `templates/static/layout.html.twig`). Avec l'accueil, les seules pages indexables. La
  déclaration d'accessibilité a pour source `docs/04-test/audit-accessibilite.md` : la
  redater et la corriger quand un nouvel audit a lieu.
- Aperçu du tunnel : un seul gabarit, `_aside_preview.html.twig`, à toutes les étapes. À
  l'étape 4, la carte est **aussi** rendue dans le flux sous `lg:` — jamais les deux visibles
  à la fois. `card-preview` écrit donc dans des cibles **au pluriel**.
- Métadonnées : `base.html.twig` pose `canonical` et Open Graph pour toutes les pages.
  L'image de partage est **générique** (`public/og-image.png`) ; une page privée remplace
  `og_title` et `og_description` par du texte muet, et porte `noindex, nofollow`.
- Pages d'erreur : silhouette commune dans `templates/error/layout.html.twig`, gabarits servis
  dans `templates/bundles/TwigBundle/Exception/` (`error404` et `error`, qui attrape tout le
  reste). Invisibles en dev : les tester avec `createClient(['debug' => false])`.
- `GiftCard` : écrite en base **seulement à la fin du tunnel** (session pendant les 4 étapes).
  Contraintes en attributs, un groupe par étape (`GiftCard::STEP_THEME`, `STEP_AMOUNT`,
  `STEP_RECIPIENT`, `STEP_MESSAGE`). `status` et dates changent ensemble via `scheduleFor()`,
  `unschedule()`, `markSent()`, sans setter public.
- Modèle complet, routes et règles métier : `docs/02-design/spec.md`.

## Conventions
- Interface et contenu en **français** ; code, classes et commits en **anglais**.
- **Design** : appliquer le skill `velin-design` (`.claude/skills/velin-design/`) pour tout
  gabarit, composant, classe Tailwind ou animation. La charte
  `docs/02-design/Guide_de_style_velin.html` est figée.
- Clé de l'API d'IA (`AI_API_KEY`) dans `.env.local`, jamais dans le dépôt, et vide dans
  `.env.test` : aucun test ne part sur le réseau. Message de repli si l'API échoue. Le texte de
  l'IA est non fiable : toujours échappé dans Twig, jamais `|raw`.
- Code d'une carte : 12 caractères, `random_int()`, alphabet de 30 signes sans 0, 1, I, L, O, U.
  Jamais déductible de l'id.
- **Qualité** : PHPStan au **niveau max**, sans fichier de baseline. Une erreur se corrige ;
  si elle ne peut pas l'être, elle porte un `@phpstan-ignore` **sur sa ligne, avec sa raison**.
  Il y en a deux dans tout le projet. Le style est tenu par PHP CS Fixer (`@Symfony`,
  `@PHP83Migration`, `declare(strict_types=1)`) sur `src/` et `tests/` : ne pas le discuter,
  le lancer.
- Relecture selon `REVIEW.md`.

## Ce que Claude rate souvent
- Lancer `php bin/console` au lieu de `symfony console`.
- Écrire un hex, un dégradé ou `rounded-lg` dans un gabarit ; utiliser `or` pour du texte.
- Oublier `motion-reduce:animate-none`, ou laisser un élément invisible sans animation.
- Ajouter une variante de composant sans l'ajouter à `/_styleguide`.
- Ajouter un setter public sur `status`, `sendAt` ou `sentAt`.
- Mettre des classes Tailwind dans `src/Enum/`.
- Oublier `min-w-0` sur un `<svg>` dans une grille ou un flex : sans `width`/`height`, il vaut
  300×150 et fait déborder son conteneur sur mobile.
- Construire un lien dans un worker sans penser à `DEFAULT_URI` : hors requête HTTP, `path()` et
  `generate()` retombent dessus, et le destinataire reçoit un lien vers `localhost`.
- Compter sur `hidden` seul alors que l'élément porte aussi `flex`, `grid` ou `block` :
  l'utilitaire de display gagne. Une règle de base dans `app.css` force désormais
  `[hidden] { display: none !important; }` — ne pas la retirer.
- Écrire un hex dans un gabarit : seuls `templates/email/`, `templates/pdf/` et les SVG
  autonomes de `templates/styleguide/` (`motif.svg.twig`, `og.svg.twig`) y ont droit, parce que
  ni un client mail, ni Dompdf, ni un SVG autonome ne lit Tailwind.

## Avancement
Étapes 1 (fondations UI), 2 (données), 3 (tunnel, `Stepper`, `ThemeCard`), 4 (carte animée :
`GiftCard`, `CardMotif`, `/carte/{code}`, 404 de marque), 5 (e-mail, Messenger, Scheduler,
confirmation S5), 6 (PDF : `CardPdfRenderer`, `/carte/{code}/pdf`, polices embarquées),
7 (accueil S0, métadonnées de partage, favicons, `robots.txt`, page d'erreur générique),
8 (`MessageGenerator`, repli, régénération plafonnée), 9 (audit AA, `AccessibilityTest`) et
10 (pied de page, `/a-propos`, `/accessibilite`, colonne d'aperçu à l'étape 4) et 11 (PHPStan
niveau max, PHP CS Fixer, `composer qualite`, tests de `CardCreator`, `CardSender` et
`FormErrorExtension`) faites. Prochaine : étape 12, déploiement.

Accessibilité : l'audit est dans `docs/04-test/audit-accessibilite.md`. Les règles de structure
sont tenues par `tests/Controller/AccessibilityTest.php`. **La passe au lecteur d'écran reste à
faire par une personne** — elle ne se pilote pas d'ici.

`.env.dev` a été supprimé à l'étape 11 : il ne portait qu'un `APP_SECRET` de développement,
qui ne signait rien ici (CSRF *stateless*, aucune authentification, aucun `UriSigner`). En
production, `APP_SECRET` vient de l'environnement de l'hébergeur, jamais d'un fichier versionné.

Aucun appel réel à l'API d'IA n'a encore eu lieu : `.env.local` n'a pas de clé. Le jour où elle
est posée, vérifier la **longueur** des réponses (voir `docs/03-build/etape-08-ia.md`).
Détail : `docs/03-build/plan-de-realisation.md`.
