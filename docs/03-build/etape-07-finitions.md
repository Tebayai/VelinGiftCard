# Étape 7 : Accueil et finitions

**Statut** : fait · **Lit** : [`../02-design/spec.md`](../02-design/spec.md) §1 (S0),
§3 (page publique), §4 · wireframes **S0**, **R2** · charte, sections « Couleurs », « Carte »,
« Pied de page »

## Objectif
Compléter le parcours : une vraie page d'accueil, les métadonnées de partage, le favicon,
une page d'erreur générique et les dernières finitions visibles.

## Ce que l'étape ne fait pas
- **Le message écrit par l'IA** (`MessageGenerator`) n'entre pas ici. Le risque ouvert du plan
  de réalisation (« `MessageGenerator` n'est porté par aucune étape ») est tranché dans le même
  commit : il devient une **étape à part entière, la nouvelle étape 8**, et les étapes
  suivantes sont décalées d'un rang. Raison : appel HTTP, clé d'API, garde-fous sur un texte non
  fiable, états *chargement* / *erreur* / *régénérer* de S4 — deux jours de travail, soit plus
  que l'étape entière qu'on allongerait. `FallbackMessage` continue de tenir le rôle d'ici là.
- **L'audit d'accessibilité et le passage à 320 px** restent l'étape 9 (ex-8). Seules les
  finitions déjà repérées et chiffrées en minutes sont reprises ici.
- Pas de page « Aide », pas de mentions légales : aucune route de ce genre n'existe dans la
  spec. Le lien « Aide » dessiné dans l'en-tête de S0 n'est donc **pas** repris (écart assumé,
  consigné plus bas).

## Fichiers modifiés
| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `templates/home/index.html.twig` | réécriture complète | la page actuelle est un banc d'essai des tokens, posé à l'étape 0 ; S0 la remplace |
| `templates/base.html.twig` | modification | blocs `og_*`, Open Graph et Twitter card, favicons PNG, `canonical` |
| `templates/bundles/TwigBundle/Exception/error.html.twig` | création | page d'erreur générique (500 et le reste), au ton de la marque |
| `templates/bundles/TwigBundle/Exception/error404.html.twig` | modification | partager la mise en forme avec la page générique, garder son texte propre aux cartes |
| `templates/create/step.html.twig` | modification | `noindex, nofollow`, et la barre d'actions qui débordait sur mobile |
| `templates/create/confirmation.html.twig` | modification | idem, et la page porte un code de carte |
| `src/Twig/Components/Button.php` | modification | la hauteur devient un minimum : un libellé long n'est plus coupé |
| `templates/components/Footer.html.twig` | modification | année courante et lien de retour à l'accueil |
| `public/robots.txt` | création | interdire `/carte/`, `/creer/` et `/_styleguide` aux robots |
| `public/favicon-32.png`, `public/apple-touch-icon.png` | création | Safari et les écrans d'accueil ne lisent pas le SVG |
| `public/og-image.png` | création | image de partage 1200 × 630, fabriquée depuis un gabarit SVG |
| `templates/styleguide/og.svg.twig` | création | source de l'image de partage, comme `motif.svg.twig` l'est des PNG d'e-mail |
| `src/Controller/StyleguideController.php` | modification | route de rendu de ce SVG, fermée en production |
| `templates/styleguide/index.html.twig` | modification | entrée « Partage » dans le catalogue |
| `tests/Controller/HomeControllerTest.php` | modification | la page d'accueil réelle, et ses métadonnées |
| `tests/Controller/ErrorPageTest.php` | création | la 404 et la page générique en `debug => false` |
| `tests/Controller/CreateControllerTest.php` | modification | `noindex` sur le tunnel |
| `docs/03-build/plan-de-realisation.md` | modification | arbitrage `MessageGenerator`, renumérotation, avancement |
| `docs/02-design/spec.md` | modification | décision D11 (métadonnées et indexation) |
| `CLAUDE.md`, `README.md` | modification | avancement |

## Ordre des travaux
1. **Trancher `MessageGenerator`** dans `plan-de-realisation.md` : nouvelle étape 8, étapes 8 à
   11 décalées en 9 à 12, risque retiré de la liste des risques ouverts. Mettre à jour la note
   « à corriger à l'étape 8 » de `etape-06-pdf.md`.
2. **Page d'accueil** (S0), mobile d'abord :
   - bandeau de surtitre `Cartes cadeaux` en `or-fonce`, titre « Une attention qui se garde »,
     paragraphe de promesse, **un seul** bouton `primary` vers `/creer` ;
   - `<twig:GiftCard theme="classique" :amount="50" message="…" sender="Julien" />` en
     démonstration, sous le bouton sur mobile, à droite du texte à partir de `md:` ;
   - trois arguments en `<ul>` avec `<twig:Icon name="check">` dans une pastille **carrée**
     `rounded-carte` : la pastille ronde du wireframe est réservée au stepper, et la
     confirmation de l'étape 5 a déjà tranché dans ce sens ;
   - la carte de démonstration est animée, donc `motion-reduce` doit la laisser lisible : le
     composant s'en charge déjà, le vérifier.
3. **Métadonnées** dans `base.html.twig` : `og:title`, `og:description`, `og:type`, `og:url`,
   `og:image` (+ `og:image:alt`), `twitter:card`, `link rel="canonical"`. Chaque valeur passe
   par un bloc Twig, pour qu'une page puisse la surcharger sans réécrire l'en-tête.
4. **Favicon et image de partage** : `templates/styleguide/og.svg.twig` (1200 × 630, fond
   `bordeaux-profond`, monogramme et motif en `or-clair`), route de rendu `image/svg+xml`, puis
   conversion en PNG par la commande consignée en tête du gabarit — même procédé qu'aux motifs
   d'e-mail. Idem pour `favicon-32.png` et `apple-touch-icon.png` depuis `favicon.svg`.
5. **`robots.txt`** : `Disallow` sur `/carte/`, `/creer/` et `/_styleguide`, et rien d'autre.
6. **Page d'erreur générique** `error.html.twig` : même silhouette que la 404 (grand nombre
   décoratif, titre, phrase, bouton de retour), texte neutre (« Cette page n'a pas pu
   s'afficher »), `noindex`. Symfony la sert pour tout code sans gabarit dédié.
7. **`noindex, nofollow`** sur le tunnel et la confirmation.
8. **Finition de la barre d'actions de S4** : à 320 px, « Envoyer la carte » passe sur trois
   lignes et son texte est coupé par la hauteur fixe du bouton. Laisser la hauteur servir de
   minimum et empiler les deux boutons sous `sm:`.
9. **Pied de page** : année courante à côté de la mention « marque fictive », et la marque
   devient un lien vers l'accueil.
10. Relire les textes d'erreur existants du tunnel : une seule voix, pas de jargon.
11. Tests, lints, captures, mise à jour de la documentation.

## Risques
- **La carte de démonstration de l'accueil** est la première chose que voit un visiteur et la
  première qu'il voit casser : à 320 px le bloc texte de la carte est étroit, et un message trop
  long la fait déborder. Choisir un message court et vérifier à 320 px, sans tricher sur la
  longueur.
- **La renumérotation des étapes** touche plusieurs documents ; un renvoi oublié rend le plan
  incohérent. Faire un `grep` sur « étape 8 », « étape 9 », « étape 10 », « étape 11 » dans
  `docs/`, `CLAUDE.md` et `README.md` avant de committer.
- **L'image de partage** fabriquée hors ligne vieillira en silence si la charte bouge. La charte
  est figée, et la commande de fabrication est écrite en tête du gabarit : le risque est accepté.
- **La page d'erreur générique** ne se voit ni en dev ni en test sans effort : Symfony montre la
  page d'exception à la place. La tester avec `createClient(['debug' => false])`, comme la 404.
- **Open Graph sur une page privée** : le PDF et la carte ne doivent rien laisser fuir. Les
  métadonnées de partage restent **génériques**, jamais le message ni le montant d'une carte.

## Solutions écartées
- **Rendre la carte de démonstration dynamique** (un thème tiré au hasard, ou tournant) :
  joli, mais il faudrait que le rendu reste stable en test, et l'accueil n'y gagne rien.
  Un thème fixe, `classique`, celui de la charte.
- **Une page « Aide » ou « Mentions légales »** : hors spec, et la mention « marque fictive »
  du pied de page dit déjà l'essentiel. La poser ici créerait une route que rien ne décrit.
- **Un `site.webmanifest` et un jeu complet d'icônes** : Vélin n'est pas une application
  installable. Deux PNG et le SVG couvrent les navigateurs réels.
- **Générer l'image de partage à la volée** (une route qui rend le PNG) : coût de Dompdf ou
  d'une bibliothèque d'images pour une image qui ne change jamais. Un fichier statique suffit.
- **Repousser la finition de la barre d'actions à l'étape 9** : elle était consignée ainsi à
  l'étape 6, mais c'est une finition visible, elle tient en une ligne de classes, et cette
  étape s'appelle « finitions ».

## Preuve
Ce qui démontre que l'étape est faite :
- **tests** : `HomeControllerTest` (titre, promesse, un seul bouton vers `/creer`, carte de
  démonstration présente, `og:image` et `canonical` dans l'en-tête) ; `ErrorPageTest` (404 et
  page générique en `debug => false`, toutes deux `noindex`, toutes deux avec un retour vers
  l'accueil) ; `CreateControllerTest` (`noindex` sur une étape du tunnel et sur la
  confirmation) ; `StyleguideControllerTest` (la route de l'image de partage répond en dev et
  est absente en production) ;
- **vérifications manuelles** : accueil à 320 px et à 1280 px, navigation au clavier de bout en
  bout (évitement, en-tête, bouton, pied de page), `prefers-reduced-motion` (la carte de
  démonstration reste lisible), `robots.txt` servi, favicon affiché, `og-image.png` ouverte et
  regardée, S4 à 320 px après la finition de la barre d'actions ;
- **styleguide** : section « Partage » avec l'image et la commande de fabrication ; aucune
  nouvelle variante de composant n'est attendue — si la pastille carrée de l'accueil en
  introduisait une, elle s'y ajoute.

---

## Écarts au plan
Le plan a été suivi, à six détails près, tous constatés en cours de route.

1. **`HomeController` n'a pas bougé.** Le plan prévoyait de lui faire passer les arguments et
   la carte de démonstration. Ce sont trois phrases et quatre valeurs fixes, c'est-à-dire du
   contenu de gabarit : les faire transiter par le contrôleur l'épaissit sans rien apporter.
   Le contrôleur rend la vue, point.
2. **La barre d'actions s'empile sous `sm:` (640 px), pas sous 360 px.** Première tentative :
   côte à côte dès 360 px, pour coller aux wireframes dessinés à 390 px. La capture a tranché :
   à 390 px, « Envoyer la carte » passe quand même sur deux lignes. En relisant le wireframe,
   on y retrouve exactement les mêmes classes (`h-12 px-8`, `flex-[2]`, chasse de 0,16 em) :
   le dessin ne montre pas le défaut parce qu'il y est tronqué, lui aussi. Empilés jusqu'à
   640 px, les deux libellés s'écrivent en entier, et les cibles tactiles y gagnent.
3. **`Button` passe de `h-12` à `min-h-12`**, avec `py-2` et `text-center`. La hauteur fixe
   était la vraie cause de la coupe ; le reste n'était que du débordement. Aucun autre bouton
   du site ne change de taille, puisqu'ils tiennent tous sur une ligne.
4. **La démonstration « Largeurs » du styleguide reproduit maintenant la vraie barre**, avec le
   libellé le plus long et la largeur de la colonne du tunnel. Elle montrait `flex-1` et
   `flex-[2]` dans une boîte de 384 px, ce qui ne disait plus la vérité.
5. **`og:title` et `og:description` sont des blocs Twig**, et non des valeurs calculées dans le
   contrôleur : `/carte/{code}` les remplace par du texte muet. Sans cela, le titre de la page
   — « Une attention de la part de Julien » — serait parti dans l'aperçu de tout lien collé
   dans une messagerie.
6. **Le favicon porte sa propre commande de fabrication**, en commentaire dans
   `public/favicon.svg`, puisque c'est lui la source des deux PNG. Le plan la plaçait dans le
   gabarit de base, où elle n'aurait rien eu à voir avec le reste.

## Vérifications passées
- `symfony php bin/phpunit` : **172 tests, 677 assertions**, dont neuf nouveaux
  (`HomeControllerTest`, `ErrorPageTest`, `noindex` du tunnel, source de l'image de partage).
- `lint:twig` (33 fichiers) et `lint:container` verts ; `php -l` sur les fichiers touchés.
- Aucun hex hors des supports contraints, aucun dégradé, aucun rayon interdit, aucun texte en
  `or` nu dans le diff.
- `/_styleguide` et `/_styleguide/og.svg` : 404 en production (`router:match --env=prod`).
- Accueil regardé à **320 px**, 390 px et 1280 px, et en **mouvement réduit** : la carte de
  démonstration reste entièrement lisible sans animation.
- Barre d'actions de S4 regardée à 320 px et 390 px, sur la vraie page du tunnel : les deux
  libellés s'écrivent en entier, rien n'est coupé.
- `og-image.png` ouverte et regardée : les deux polices de la charte sont bien chargées.

## À signaler, hors périmètre
Sans JavaScript, l'étape 4 du tunnel affiche les champs « Date » et « Heure » même en mode
« Maintenant » (Stimulus les replie quand il est là). C'est visible sur les captures faites
ici. Le tunnel reste utilisable et l'envoi immédiat fonctionne : le défaut est cosmétique,
antérieur à cette étape, et relève de l'étape 9.
