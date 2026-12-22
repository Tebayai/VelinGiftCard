# Étape 06 : le PDF

**Statut** : fait · **Lit** : spec §1 (S4, S5, R1, P1), §2, §3, §4, §6,
wireframes S4, S5, R1, P1 · **Skill** : [`velin-design`](../../.claude/skills/velin-design/SKILL.md)

## Contexte
Les étapes 1 à 5 sont faites, 152 tests passent. Ce qui existe déjà et qui sert ici :

- **Dompdf 3.1.6**, installé à l'étape 0 et jamais utilisé. Il embarque Helvetica, Times,
  Courier et les DejaVu ; aucune des polices de la charte.
- `GiftCard::getFormattedCode()` : `K7M2-QX9T-PA4B`, écrit à l'étape 2 **pour cet écran**,
  et encore utilisé nulle part.
- `CardStatus::Draft` : « enregistrée, aucun envoi demandé — par exemple une carte dont on n'a
  pris que le PDF ». Depuis la décision D9, plus aucun chemin ne produit de `draft` : l'étape 6
  est celle qui lui rend son sens.
- Les trois PNG de l'étape 5 (`assets/images/email/`), fabriqués depuis `CardMotif`.
- Le bouton « Télécharger le PDF » du wireframe R1, **volontairement omis à l'étape 4** parce
  que la route n'existait pas : un `path()` vers une route absente casse le rendu.
- Le composant `GiftCard` ne sert pas ici : Dompdf ne lit ni flex, ni grid, ni Tailwind.

## Objectif
Une version imprimable de la carte, A5 paysage, téléchargeable depuis la page du destinataire et
depuis la fin du tunnel.

## Conception

### Le document (P1)
A5 paysage, 210 × 148 mm, fond bordeaux pleine page, filet doré, deux colonnes : le motif à
gauche, à droite « Vélin », le message, le montant, « De la part de … » et le code formaté.

Contraintes du support, à écrire en commentaire en tête du gabarit, comme pour l'e-mail :

- **Une table à deux colonnes, largeurs en millimètres.** Ni flex, ni grid, ni Tailwind.
- **Les couleurs de la charte en hexadécimal**, posées une seule fois dans un `{% set %}`.
- `setPaper('a5', 'landscape')` **en PHP**, pas `@page { size: … }` : Dompdf lit mal la règle.
- **Version statique** : pas d'animation, pas de SVG. Le motif est le PNG du thème.

### Les mêmes trois images pour deux supports
Le PDF a besoin du motif que l'e-mail a déjà. `assets/images/email/` devient
`assets/images/motifs/` : le dossier ne dépend plus de l'usage. Touche `CardMailer`, la section
« E-mail » du styleguide et le commentaire de fabrication.

### Les polices (option A retenue)
Dompdf n'a ni Cormorant Garamond ni Jost, et ne sait pas aller les chercher chez Google.

- **Option A, retenue** : verser trois fichiers TTF dans `assets/fonts/`
  (Cormorant Garamond SemiBold et Medium Italic, Jost Regular), avec leur licence `OFL.txt`.
  Les deux familles sont sous licence SIL OFL : la redistribution est permise. Environ 600 ko
  versionnés, déclarés par `@font-face` avec un chemin local. Le PDF ressemble alors à la carte.
- **Option B** : DejaVu Serif et DejaVu Sans, déjà dans Dompdf. Zéro fichier à verser, mais le
  PDF ne ressemble plus à la marque — sur un projet dont le rendu visuel est l'argument, c'est
  cher payé.

Le cache de polices de Dompdf va dans `var/`, jamais dans `vendor/` : un `composer install` de
production ne doit rien avoir à réécrire.

### Trois portes d'entrée
| Écran | Bouton | Ce qu'il fait |
|---|---|---|
| R1, carte ouverte | « Télécharger le PDF », secondaire | lien vers la route |
| S5, confirmation | idem, dans les trois états | lien vers la route |
| S4, dernière étape | « Télécharger le PDF » | **second bouton de soumission** du formulaire |

À S4, le bouton n'est pas un lien : la carte n'existe pas encore, elle n'a donc pas de code. Il
soumet le même formulaire avec `name="action" value="pdf"` ; le contrôleur crée la carte en
`draft` — aucun envoi demandé — et redirige vers la confirmation, d'où le téléchargement part en
un clic. `twig:Button` passe déjà `name` et `value` au `<button>`, rien à changer au composant.

Renvoyer le PDF directement en réponse à S4 serait plus court d'un clic, mais laisserait
l'utilisateur sur une page morte : le brouillon de session est vidé, et son bouton « Envoyer la
carte » créerait une deuxième carte.

### La route
`/carte/{code}/pdf`, en `GET`, mêmes `requirements` que la page de la carte : un code mal formé
tombe en 404 sans toucher la base. Elle ne change **aucun** état, n'affiche pas l'adresse du
destinataire, et renvoie
`Content-Disposition: attachment; filename="velin-K7M2-QX9T-PA4B.pdf"`.

Un PDF n'a pas de `<meta name="robots">` : le `noindex` passe par l'en-tête
`X-Robots-Tag: noindex, nofollow`, comme sur la page R1.

### Sécurité
- `isRemoteEnabled(false)` : le gabarit ne doit jamais aller chercher une URL. Le message vient
  de l'utilisateur ou de l'IA, c'est du contenu non fiable (spec §4).
- `setChroot()` sur les seuls dossiers des images et des polices.
- `isPhpEnabled(false)` (valeur par défaut, posée explicitement) : pas de `<script type="text/php">`.
- Échappement Twig partout, comme ailleurs.

### Accessibilité
Dompdf ne produit pas de PDF balisé, et aucune option ne le lui fera faire. Ce que l'on peut
tenir : du **vrai texte** sélectionnable et non une image, la langue du document, un titre dans
les métadonnées, et les contrastes de la charte. La version accessible de la carte reste la page
HTML, qui est le chemin principal : le PDF est un souvenir à garder, pas le support de lecture.
À redire tel quel à l'étape 8.

## Fichiers modifiés
| Fichier | Action | Pourquoi |
|---|---|---|
| `docs/03-build/etape-06-pdf.md` | création | ce plan, versionné avant le code |
| `src/Service/CardPdfRenderer.php` | création | `html()` puis `render()` : le gabarit est testable sans Dompdf |
| `templates/pdf/card.html.twig` | création | P1, table et millimètres |
| `assets/fonts/*.ttf`, `assets/fonts/OFL.txt` | création | option A ci-dessus |
| `assets/images/email/` → `assets/images/motifs/` | déplacement | les mêmes images servent l'e-mail et le PDF |
| `src/Service/CardMailer.php` | modification | nouveau chemin des images |
| `src/Controller/CardController.php` | modification | route `/carte/{code}/pdf` |
| `src/Controller/CreateController.php` | modification | le bouton « PDF » de S4 crée une carte `draft` |
| `src/Controller/StyleguideController.php` | modification | aperçu HTML du gabarit PDF, hors production |
| `templates/card/show.html.twig` | modification | le bouton promis à l'étape 4 |
| `templates/create/confirmation.html.twig` | modification | bouton PDF dans les trois états |
| `templates/create/_step_apercu.html.twig` | modification | second bouton de soumission |
| `templates/styleguide/index.html.twig` | modification | section « PDF » ; renommage des images |
| `tests/Service/CardPdfRendererTest.php` | création | voir « Preuve » |
| `tests/Controller/CardControllerTest.php` | modification | la route, le nom du fichier, la 404 |
| `tests/Controller/CreateControllerTest.php` | modification | le chemin « PDF » du tunnel |
| `docs/02-design/spec.md` | modification | décision D10 (le PDF de S4 crée une carte `draft`) |
| `docs/03-build/plan-de-realisation.md`, `docs/04-test/strategie-de-tests.md`, `CLAUDE.md`, `README.md` | modification | avancement |

## Ordre des travaux
1. Committer ce plan.
2. Renommer le dossier des images, remettre les 152 tests au vert.
3. Les polices : verser les TTF, les déclarer, vérifier qu'un accent et une espace insécable
   sortent correctement — c'est là que les PDF se ratent.
4. Le gabarit, vu dans le navigateur par la route d'aperçu, puis vu en PDF.
5. `CardPdfRenderer`, la route, le nom du fichier, les en-têtes.
6. Les trois boutons, dont le second bouton de soumission de S4 et la carte `draft`.
7. Styleguide, documentation, relecture selon `REVIEW.md`, `symfony php bin/phpunit`.

## Écarts au plan
Constatés pendant la réalisation, consignés ici comme le demande le cycle. Les trois premiers
sont des contournements de Dompdf, trouvés en regardant le PDF, pas en lisant la documentation :

- **Le fond pleine page est hors flux** (`position: absolute`, `z-index: -1`). Une boîte de
  148 mm dans le flux occupe la page au millimètre près : le moindre arrondi la fait basculer
  sur une deuxième feuille. Sans `z-index: -1`, elle recouvre tout le reste — le premier essai
  a donné une page entièrement bordeaux.
- **Les largeurs sont en millimètres, pas en pourcentage.** Dompdf rapporte le `width: 100%`
  d'une table à la **page** et non à son conteneur : le texte sortait du cadre doré par la
  droite. Mesuré sur le rendu, avec le message le plus long.
- **Les hauteurs sont posées sur les cellules**, pas sur la table : Dompdf n'étire pas une
  table, et le texte restait collé en haut au lieu d'être centré.
- **Trois adresses de polices plutôt qu'un dossier.** AssetMapper ajoute une empreinte au nom
  des fichiers (`Jost-Regular-a1b2c3.ttf`) : un préfixe commun ne suffit pas pour la page
  d'aperçu. Le gabarit reçoit `fonts.titre`, `fonts.titre_italique` et `fonts.corps`.
- **D10 précisée en cours de route** : avec « Programmer », le bouton PDF **conserve** la date
  saisie. La première version l'effaçait, ce qui jetait une intention exprimée par
  l'utilisateur sans rien lui dire.
- **Le test de page unique compte `/Type /Page` moins `/Type /Pages`** : la chaîne du nœud de
  l'arbre contient celle de la feuille, et un document d'une page en affiche donc deux.
- **Les licences et le README des polices sont exclus d'AssetMapper** : les `.ttf` restent dans
  la carte des assets (la page d'aperçu les charge par URL), leur documentation n'a rien à
  faire dans `public/`.

## À signaler, hors périmètre
À 320 px, le bouton « Envoyer la carte » de la barre d'actions du tunnel passe sur trois lignes
et son texte est coupé par la hauteur fixe du bouton. Le défaut est antérieur à cette étape
(barre posée à l'étape 3) et n'a rien à voir avec le PDF ; il est visible sur la capture de S4
faite ici. À corriger à l'étape 8, ou avant si vous préférez.

## Risques
- **Les polices.** C'est le risque principal et il est connu d'avance : chemin introuvable,
  cache non inscriptible, accents absents d'un sous-ensemble. Repli immédiat en option B si
  l'heure tourne, et l'écart est consigné.
- **La mise en page qui déborde** : un message de 120 caractères, un montant à trois chiffres et
  un prénom long dans un A5 paysage. Dompdf ne prévient pas, il coupe ou passe à la page 2.
  Un test vérifie que le document fait **une seule page** avec les valeurs les plus longues.
- **Dompdf écrit dans `vendor/`** si on ne lui donne pas de répertoire de cache : cassant en
  production, où `vendor/` est souvent en lecture seule.
- **La mémoire et le temps** : Dompdf est lent. Pour une page A5 avec une image, c'est sans
  conséquence, mais la génération reste synchrone dans la requête ; si elle dépassait la
  seconde, elle passerait par Messenger comme l'e-mail. À mesurer, pas à supposer.
- **Le PNG pèse plus lourd que nécessaire** : 640 × 640 pour un motif affiché à 40 mm. À vérifier
  sur le poids du PDF ; si c'est gênant, une seconde taille d'image, pas une image étirée.
- **Un PDF n'est pas une page web** : pas de `prefers-reduced-motion`, pas de focus, pas de
  lecteur d'écran digne de ce nom. Ne pas le présenter comme accessible (voir ci-dessus).

## Solutions écartées
- **Le SVG dans le PDF** : Dompdf le gère mal et jamais avec `currentColor`. Le PNG est déjà là
  et donne le même dessin.
- **Rendre le PDF depuis le composant `GiftCard`** : son gabarit est écrit en Tailwind, que
  Dompdf ne lit pas. Deux gabarits pour deux supports, comme pour l'e-mail — c'est le prix du
  support contraint, et la charte l'annonce.
- **Générer le PDF à l'avance, à la création de la carte** : un fichier à stocker, à invalider,
  à sauvegarder, pour un document que personne ne demandera peut-être jamais.
- **Attacher le PDF à l'e-mail** : le wireframe E1 ne le montre pas, et une pièce jointe de
  plusieurs centaines de kilo-octets nuit à la délivrabilité. Le lien suffit.
- **Une bibliothèque qui pilote un navigateur** (wkhtmltopdf, Gotenberg, Chrome sans fenêtre) :
  bien meilleur rendu, mais un binaire ou un service de plus à déployer à l'étape 10. Dompdf est
  déjà installé et la spec l'a choisi.
- **Un PDF A4 portrait** : le format de la carte est 3/2 ; l'A5 paysage s'en approche et se
  glisse dans une enveloppe.

## Preuve
Tests (`symfony php bin/phpunit`, les 152 existants restent verts) :
- `tests/Service/CardPdfRendererTest.php` :
  - le document commence par `%PDF-` et pèse plus de quelques kilo-octets ;
  - il tient en **une seule page**, même avec un message de 120 caractères, 500 € et un nom
    d'expéditeur long ;
  - le HTML qui part dans Dompdf contient le message, le montant et le code **formaté** ;
  - il ne contient ni l'adresse e-mail du destinataire, ni l'id ;
  - un message contenant `<script>` ressort échappé ;
  - le nom de fichier proposé est `velin-K7M2-QX9T-PA4B.pdf` ;
  - les trois thèmes rendent les trois images.
- `tests/Controller/CardControllerTest.php` : `/carte/{code}/pdf` répond 200 en
  `application/pdf`, avec `Content-Disposition: attachment` et `X-Robots-Tag` ; un code inconnu
  ou mal formé donne 404 ; le statut de la carte **n'est pas modifié** par le téléchargement.
- `tests/Controller/CreateControllerTest.php` : « Télécharger le PDF » à la dernière étape crée
  une carte `draft`, **n'envoie rien** (aucun message en file) et mène à la confirmation, qui
  propose le PDF.
- `tests/Controller/StyleguideControllerTest.php` : l'aperçu du gabarit PDF répond pour les trois
  thèmes.

Vérifications manuelles (`symfony serve -d`) :
- le PDF ouvert dans un lecteur : A5 paysage, une page, texte sélectionnable, accents et « € »
  corrects, polices de la marque ;
- imprimé (ou aperçu avant impression) : les marges ne coupent rien ;
- depuis les trois boutons : page du destinataire, confirmation, dernière étape du tunnel ;
- au clavier : les boutons sont atteignables, le focus est visible ;
- à 320 px : les boutons de S4 et de S5 passent à la ligne sans déborder.
