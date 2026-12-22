# Étape 04 : la carte animée

**Statut** : fait · **Lit** : spec §1 (S0, S4, R1, R2), §2, §3, §4, wireframes S0, S4, R1, R2 ·
**Skill** : [`velin-design`](../../.claude/skills/velin-design/SKILL.md)

## Contexte
Le tunnel (étape 3) est terminé et les 104 tests passent. Ce qui existe déjà et qui sert ici :

- `templates/create/_preview.html.twig` : un **aperçu provisoire en aplat**, posé à l'étape 3 avec
  la mention « sera remplacé par le composant `GiftCard` à l'étape 4 ». C'est ce fichier qu'on remplace.
- `templates/components/ThemeCard.html.twig` : le bandeau bordeaux a un `{% block illustration %}`
  **vide**, laissé pour les motifs de cette étape.
- `assets/styles/app.css` : la classe `.trace` (`stroke-dasharray: 1`) est en place, justifiée en
  commentaire ; c'est le seul CSS personnalisé prévu pour l'animation.
- `tailwind.config.js` : les keyframes `draw` (`strokeDashoffset` 1 → 0, 1,4 s) et `rise`
  (0,7 s) existent et ne sont encore utilisées nulle part.
- `GiftCardRepository::findOneByCode()` : la seule façon d'atteindre une carte par son code.

Rien de tout cela n'a encore de rendu : l'étape 4 est le premier endroit où la carte existe vraiment.

**Correctif préalable** (hors périmètre de l'étape, à committer à part) : `MessageStepType` prenait
une date vide pour une date renseignée (`''` au lieu de `null` selon le transformateur), ce qui
faisait apparaître « La date d'envoi doit être dans le futur » au lieu de « Indiquez la date et
l'heure de l'envoi ». Corrigé dans le code, pas dans le test ; l'étape 3 est maintenant verte.

## Objectif
Le cœur visuel du projet : un composant `GiftCard` avec trois motifs SVG et une animation de tracé,
et la page publique `/carte/{code}` où le destinataire ouvre sa carte, avec une 404 au ton de la marque.

## Conception

### Un composant, trois usages
`<twig:GiftCard>` est rendu dans trois contextes qui n'ont pas les mêmes données :

| Contexte | Données | Particularité |
|---|---|---|
| Aperçu du tunnel (S4, D4) | brouillon en session, champs souvent vides | textes de remplacement, cibles de l'aperçu en direct |
| Page du destinataire (R1) | entité complète | c'est la version de référence |
| `/_styleguide` | valeurs de démonstration | les 3 thèmes, animé et au repos |

Le composant prend donc des **valeurs simples**, pas l'entité : `theme`, `amount`, `message`,
`sender`. Deux raisons : l'aperçu n'a pas d'entité complète à montrer, et `App\Twig\Components\GiftCard`
n'a pas à connaître `App\Entity\GiftCard` (deux classes de même nom court dans le même rendu).

```twig
<twig:GiftCard theme="noel" :amount="50" message="Pour toi, Camille…" sender="Julien" />
<twig:GiftCard :theme="card.theme" :amount="card.amount" :message="card.message"
               :sender="card.senderName" :live="true" />   {# aperçu du tunnel #}
<twig:GiftCard theme="classique" :animated="false" />      {# styleguide, état au repos #}
```

- `animated` (défaut `true`) : joue le tracé et la montée du texte. À `false`, tout est dessiné
  d'emblée — c'est aussi ce que rend `prefers-reduced-motion`, donc le même rendu est vérifiable
  à l'œil dans le styleguide.
- `live` (défaut `false`) : ajoute les attributs `data-card-preview-target` et les **trois** motifs
  (un seul visible) pour que l'aperçu en direct change de motif au changement de thème. La page
  publique n'embarque pas ce poids.

### Les motifs : un composant `CardMotif`
Un motif par thème, sur la convention déjà suivie par `Icon` : un seul gabarit, une branche par
valeur de l'enum, `stroke="currentColor"` pour que la couleur vienne du parent (`text-or-clair`),
jamais un hex comme dans les wireframes.

| Thème | Motif | Tracés |
|---|---|---|
| Classique | monogramme V dans un cadre, encadré de deux rameaux de laurier | le dessin des wireframes S0 et R1, repris tel quel |
| Noël | sapin au trait, étoile au sommet, quelques étoiles autour | à dessiner |
| Anniversaire | gâteau, trois bougies, flammes | à dessiner |

Contraintes communes : `viewBox="0 0 120 120"`, `fill="none"`, `stroke-width="1.6"`,
`stroke-linecap/linejoin="round"`, `pathLength="1"` sur **chaque** tracé (sinon `.trace` est faux),
`aria-hidden="true"`. Le même composant remplit le bandeau de `ThemeCard` (S1) et la carte.

### L'animation
`animate-draw` sur chaque tracé, `animate-rise` sur le bloc de texte, décalés pour que le dessin
se construise puis que le texte arrive. Les décalages passent par des **utilitaires de propriété
arbitraire** (`[animation-delay:.3s]`), pas par un `style=` en dur comme dans les wireframes :
`delay-*` de Tailwind vise `transition-delay`, pas `animation-delay`.

Chaque élément animé porte `motion-reduce:animate-none`. C'est ce qui garantit la règle de la
charte « le tracé reste visible au repos » : l'animation `draw` est déclarée `both`, donc sans
elle `stroke-dashoffset` retombe à 0, son défaut — le tracé est entier. **À vérifier à l'œil**,
c'est le risque principal de l'étape.

### La page du destinataire
Une seule route, `/carte/{code}`, avec `requirements: ['code' => '[A-Z0-9]{12}']` : un code mal
formé tombe en 404 sans toucher la base. Deux états sur la même URL :

- **fermée** (défaut, c'est ce que donne le lien de l'e-mail) : « Pour {prénom} », « Une attention
  de la part de {expéditeur} », bouton « Ouvrir ma carte » ;
- **ouverte** (`/carte/{code}?ouverte=1`) : la carte animée, et un lien discret « Créer ma propre
  carte Vélin ».

« Ouvrir ma carte » est un **lien** vers `?ouverte=1` : ça marche sans JavaScript, le bouton
« Retour » du navigateur referme, et c'est testable en une requête — même logique que la décision
D6 pour le tunnel. Un contrôleur Stimulus `card-opening` intercepte le clic et ouvre sur place
(`history.pushState`) pour éviter le rechargement : du confort par-dessus, rien de plus.

La page ne change **aucun** état : pas de `status`, pas de date. Elle n'affiche ni l'id, ni
l'e-mail du destinataire. Comme l'URL est un lien privé, elle porte `<meta name="robots" content="noindex">`.

**Le bouton « Télécharger le PDF » des wireframes R1 n'est pas posé** : la route
`/carte/{code}/pdf` n'existe qu'à l'étape 6 et un `path()` vers une route absente casse le rendu.
Il arrivera avec elle.

### La 404
`templates/bundles/TwigBundle/Exception/error404.html.twig`, d'après R2 : « 404 » décoratif en
`or-fonce`, « Cette carte est introuvable », une phrase d'explication, un seul bouton de retour.
Le gabarit est **global**, pas réservé aux cartes : c'est la 404 du site, et l'étape 7 n'aura plus
qu'à en relire les textes.

## Fichiers modifiés
| Fichier | Action | Pourquoi |
|---|---|---|
| `docs/03-build/etape-04-carte.md` | création | ce plan, versionné avant le code |
| `src/Twig/Components/GiftCard.php` | création | valeurs simples, `animated`, `live`, textes de remplacement |
| `templates/components/GiftCard.html.twig` | création | `<article>` bordeaux, double filet doré, motif + texte |
| `src/Twig/Components/CardMotif.php` | création | un motif par thème, taille donnée par l'appelant |
| `templates/components/CardMotif.html.twig` | création | les 3 tracés, `currentColor`, `pathLength="1"` |
| `src/Enum/Theme.php` | modification | `illustrationLabel()` aligné sur les motifs réellement dessinés (écart relevé à l'étape 3) |
| `templates/components/ThemeCard.html.twig` | modification | le `block illustration` reçoit `<twig:CardMotif>` |
| `src/Controller/CardController.php` | création | `/carte/{code}`, 404 si le code est inconnu |
| `templates/card/show.html.twig` | création | R1, états fermé et ouvert |
| `templates/bundles/TwigBundle/Exception/error404.html.twig` | création | R2 |
| `templates/create/_preview.html.twig` | modification | n'est plus qu'un appel à `<twig:GiftCard :live="true">` |
| `assets/controllers/card_opening_controller.js` | création | ouverture sans rechargement |
| `assets/controllers/card_preview_controller.js` | modification | changer de motif au changement de thème |
| `templates/styleguide/index.html.twig` | modification | section « Carte » : 3 thèmes, animée et au repos, fermée et ouverte |
| `tests/Controller/CardControllerTest.php` | création | voir « Preuve » |
| `tests/Twig/Components/GiftCardTest.php` | création | voir « Preuve » |
| `docs/02-design/spec.md` | modification | `?ouverte=1` dans le tableau du parcours |
| `docs/03-build/plan-de-realisation.md`, `CLAUDE.md` | modification | avancement, composants posés |

## Ordre des travaux
1. Committer ce plan, et à part le correctif de `MessageStepType`.
2. `CardMotif` : les 3 motifs, posés d'abord **sans animation**, vérifiés dans `/_styleguide`.
3. `GiftCard` : structure, texte, mise à l'échelle de 320 px à l'écran large. Toujours au repos.
4. L'animation (`animate-draw`, `animate-rise`, décalages, `motion-reduce`), puis vérification à
   l'œil avec le mouvement réduit activé dans le système.
5. Branchement de l'aperçu du tunnel sur le composant ; le changement de motif en direct.
6. `CardController`, `templates/card/show.html.twig`, les deux états, la 404 — avec leurs tests.
7. Le contrôleur Stimulus `card-opening`, par-dessus une page qui marche déjà sans lui.
8. Styleguide, documentation, relecture selon `REVIEW.md`, `symfony php bin/phpunit`.

## Écarts au plan
Constatés pendant la réalisation, consignés ici comme le demande le cycle :

- **Les trois motifs existaient déjà.** Le plan prévoyait de dessiner Noël et Anniversaire : la
  charte (section « Carte », figée) les contient, avec leurs délais. Ils sont repris tels quels,
  à trois détails près imposés par nos propres règles : `stroke="currentColor"` au lieu du hex,
  la classe `hidden` au lieu de l'attribut `hidden` (qui n'existe pas en SVG), et un utilitaire
  de propriété arbitraire pour le délai au lieu d'un `style=` en dur.
- **Pas de contrôleur `card-opening`.** Turbo est déjà actif : le clic sur « Ouvrir ma carte »
  est une visite Turbo, donc sans rechargement. Un contrôleur Stimulus n'aurait rien ajouté,
  et pour ouvrir sur place il aurait fallu embarquer le message dans la page fermée, ce qui
  supprime la surprise.
- **`grid-cols-[minmax(0,1fr)]` sur la carte** : sans cette contrainte, la cale qui porte
  l'`aspect-[3/2]` réclame, dans une colonne dimensionnée automatiquement, une largeur égale à
  sa hauteur × 3/2 — donc la hauteur du texte le plus long. La carte débordait de 100 px à
  320 px. Mesuré au navigateur, pas deviné.
- **`min-w-0` sur le `<svg>`** : sans attributs `width`/`height`, un SVG vaut 300×150 par défaut
  et peut imposer cette largeur quand la place manque.
- **Nouvelle variante de bouton `or`** (aplat or clair, texte bordeaux profond, anneau de focus
  or clair) : « Ouvrir ma carte » est posé sur du bordeaux profond, où `primary` disparaîtrait.
  Ajoutée à `/_styleguide`. `ButtonTest` vérifiait `focus-visible:ring-bordeaux` pour toutes les
  variantes ; il vérifie maintenant qu'un anneau existe, quelle que soit sa couleur.
- **Bloc `metas` dans `base.html.twig`** : il fallait un endroit propre pour le `noindex` de la
  page du destinataire et de la 404.
- **Les motifs des cartes de thème sont au repos** (`:animated="false"`) : trois tracés qui se
  dessinent ensemble détourneraient d'une étape dont le but est de choisir.
- **Bug corrigé pendant l'intégration** : le contrôleur `card-preview` basculait *tous* les
  `[data-motif]` de la page, donc aussi les illustrations des trois cartes de thème, qui se
  vidaient au premier choix. Le basculement est maintenant limité au SVG de l'aperçu, désigné
  par une cible Stimulus.
- **`Theme::illustrationLabel()`** réaligné sur les motifs réellement dessinés (« monogramme
  encadré, entre deux rameaux de laurier »…). Il n'est encore utilisé nulle part : il servira
  d'`alt` au PNG de l'e-mail à l'étape 5.

## Point à trancher
La charte dit « Cormorant Garamond pour les titres et le message, à partir de 24 px », mais sa
propre section « Carte » rend le message en `text-lg sm:text-xl` (18 puis 20 px). Le composant
suit le gabarit de la carte, pas la phrase : à 24 px, un message de 120 caractères ne tient plus
dans le format 3/2 sur mobile. À arbitrer avec vous ; en l'état, la charte se contredit.

## Risques
- **Le tracé invisible au repos** : c'est le risque signalé dans le plan de réalisation et dans la
  spec §6. Un oubli de `motion-reduce:animate-none`, ou un `pathLength` manquant, et le motif
  disparaît pour une partie des visiteurs. Vérification systématique, motif par motif, mouvement
  réduit activé — et le styleguide montre l'état au repos à côté de l'état animé, pour que l'écart
  se voie.
- **Un message de 120 caractères dans un cadre `aspect-[3/2]` à 320 px** : le texte peut déborder.
  Les tailles des wireframes (17 px pour le message) sont calées sur 390 px. Essai avec le message
  le plus long possible ; si ça déborde, on garde la proportion comme `min-height` plutôt que comme
  `aspect-ratio` strict, et on documente l'écart.
- **La carte sur grand écran** : étirée à toute la largeur, les textes paraissent minuscules.
  Largeur maximale posée sur la carte, et tailles qui montent à `sm:`/`md:`.
- **La 404 n'est pas rendue par son gabarit en mode debug** : en test comme en dev, Symfony affiche
  la page d'exception. Le test qui vérifie le texte de R2 crée donc un client avec
  `static::createClient(['debug' => false])` ; les autres se contentent du code 404.
- **Les délais d'animation** : `[animation-delay:.9s]` sur le texte le rend invisible pendant
  0,9 s au chargement. Acceptable et voulu, mais il faut que `motion-reduce` le supprime, sans quoi
  un lecteur d'écran sur une page lente lirait un bloc vide.
- **Deux noms `GiftCard`** (entité et composant) : écarté en ne passant au composant que des
  valeurs simples. Si un jour le composant doit recevoir l'entité, il faudra un alias de `use`.

## Solutions écartées
- **Ouvrir la carte par `<details>` ou une case à cocher cachée (CSS seul)** : pas de rechargement,
  mais l'état n'est pas partageable, le bouton « Retour » ne fait rien, et le focus est plus dur à
  placer sur la carte ouverte.
- **Ouvrir par JavaScript seulement** : le destinataire sans JavaScript ne verrait jamais sa carte.
  Inacceptable pour la page qui est tout le produit.
- **Un fichier `.svg` par thème dans `public/`** : on perdrait `currentColor` et les classes
  d'animation Tailwind ; un `<img>` ne peut pas être animé de l'extérieur.
- **Une bibliothèque d'animation (GSAP, Lottie)** : du JavaScript et un poids inutiles pour un
  tracé que deux keyframes suffisent à faire, déjà déclarées dans `tailwind.config.js`.
- **Rejouer l'animation à chaque frappe dans l'aperçu** : fatigant et contraire à des animations
  « lentes, sans rebond ». L'aperçu ne met à jour que du texte, le tracé se joue une fois.
- **Une route `/carte/{code}/ouvrir`** : deux routes pour un même contenu, et l'URL partagée ne
  serait plus celle de l'e-mail. Le paramètre `?ouverte=1` reste sur la route de la spec.

## Preuve
Tests (`symfony php bin/phpunit`, les 104 existants doivent rester verts) :
- `tests/Controller/CardControllerTest.php` :
  - un code connu, sans paramètre : 200, la carte est fermée, « Ouvrir ma carte » est présent, le
    message **n'est pas** dans la page ;
  - `?ouverte=1` : 200, le message, le montant et l'expéditeur sont affichés ;
  - un code inconnu de 12 caractères : 404 ; un code mal formé (`abc`) : 404 ;
  - l'e-mail du destinataire n'apparaît nulle part dans la réponse ;
  - avec `debug => false`, la 404 affiche « Cette carte est introuvable » ;
  - une carte programmée ou envoyée est consultable de la même façon (la page ne lit pas `status`).
- `tests/Twig/Components/GiftCardTest.php` :
  - les 3 thèmes rendent 3 motifs différents, tous `aria-hidden` ;
  - chaque élément animé porte `motion-reduce:animate-none` ; `:animated="false"` ne rend aucune
    classe `animate-` ;
  - un message de 120 caractères et un montant de 500 € sont rendus échappés (`<script>` → texte) ;
  - sans données (aperçu vide), les textes de remplacement s'affichent et aucun `null` ne fuit.
- `StyleguideControllerTest` : la section « Carte » répond et contient les 3 thèmes.
- `CreateControllerTest` : inchangé, l'aperçu de l'étape 4 contient toujours le message.

Vérifications manuelles (`symfony serve -d`) :
- 320 px, 390 px, 1100 px : la carte tient, rien ne déborde, le message le plus long passe ;
- mouvement réduit activé dans le système : motifs entiers, texte visible, aucune animation ;
- JavaScript coupé : « Ouvrir ma carte » ouvre bien la carte ;
- au clavier seul : le lien d'ouverture est atteignable, le focus est visible, et après ouverture
  le focus arrive sur la carte ;
- au lecteur d'écran : la carte est annoncée par son contenu, les motifs ne sont pas lus ;
- `/_styleguide` : section « Carte » à jour, 3 thèmes × (animée, au repos).
