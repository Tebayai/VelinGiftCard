# Étape 10 : Pied de page et densité des écrans

**Statut** : fait · **Lit** : [`../02-design/spec.md`](../02-design/spec.md) §3 et §4 ·
[`../04-test/audit-accessibilite.md`](../04-test/audit-accessibilite.md) · la charte ·
le skill [`velin-design`](../../.claude/skills/velin-design/SKILL.md) · wireframes S0 à S4 et D1

## Objectif
Donner au pied de page un contenu qui justifie sa place, y rendre l'accessibilité visible, et
supprimer les grands vides qui restent sur les écrans larges.

## Pourquoi cette étape existe
Elle n'était pas au plan. Elle vient de deux constats faits sur le site réel, après l'étape 9 :

1. **Le pied de page est vide.** Une marque et une ligne de mention sur un aplat bordeaux de
   100 px de haut. Le wireframe le dessine ainsi, mais le wireframe dessinait un parcours à
   quatre écrans, sans audit d'accessibilité, sans page d'erreur, sans PDF. Le site a grandi,
   pas son pied de page. **C'est un écart assumé au wireframe**, à inscrire en décision.
2. **L'étape 4 laisse un trou de 380 px.** La grille du tunnel est
   `lg:grid-cols-[1fr_380px]`, et la colonne de droite n'est rendue que `{% if not step.isLast %}`.
   À la dernière étape, la piste reste réservée et vide : le formulaire occupe les deux tiers
   gauche de l'écran, le tiers droit est du beige. Ce n'est pas un choix, c'est un oubli.

S'y ajoute une demande précise : **l'accessibilité doit se voir depuis le pied de page.** Un
audit qui dort dans `docs/` n'informe personne ; une déclaration d'accessibilité liée depuis
toutes les pages, si.

## Ce que cette étape produit

### A. Un pied de page qui porte quelque chose
Trois blocs sur grand écran, empilés sur mobile, puis une ligne de mention :

| Bloc | Contenu |
|---|---|
| Marque | « Vélin », et la promesse en une ligne : « Une attention qui se garde. » |
| Le site | Accueil · Créer une carte |
| Le projet | À propos · Accessibilité · Code source (GitHub) |

Puis, séparée par un filet, la mention obligatoire, enrichie :
`2026 · Marque fictive · aucun paiement · projet de portfolio`.

La mention reste **sur toutes les pages** : c'est la règle posée à l'étape 1, et elle ne bouge
pas. Ce qui change, c'est ce qui l'entoure.

### B. Deux pages d'information
- **`/accessibilite`** — la déclaration. Niveau visé (WCAG 2.1 AA), date de l'audit, ce qui est
  conforme, ce qui ne l'est pas et pourquoi (le PDF n'est pas balisé ; aucune passe au lecteur
  d'écran n'a eu lieu), et comment signaler un problème. Le contenu vient de
  `docs/04-test/audit-accessibilite.md`, réécrit pour un visiteur, pas pour un développeur.
- **`/a-propos`** — ce qu'est Vélin : une marque fictive, un projet de portfolio de formation
  CDA, aucun paiement, aucun compte. Ce que le site enregistre quand on crée une carte (prénom
  et adresse du destinataire, prénom de l'expéditeur, message), ce qui part vers l'API d'IA
  (le prénom, le ton, le détail facultatif — **jamais** l'adresse, le nom de l'expéditeur ni le
  montant), et combien de temps tout cela reste.

Les deux pages sont **indexables** : ce sont les seules pages publiques du site avec l'accueil.

> **Pas de « mentions légales ».** Fabriquer un éditeur, un hébergeur et un numéro
> d'immatriculation pour une marque qui n'existe pas serait inventer des informations qui ont
> l'air vraies. `/a-propos` dit la même chose honnêtement : qui a fait le site, pourquoi, et ce
> qu'il fait des données.

### C. La densité des écrans larges
- **Étape 4 : l'aperçu rejoint la colonne de droite.** Sur `lg:`, la carte quitte le flux du
  formulaire et prend la place qu'occupe l'aperçu aux étapes 1 à 3, en position collante. La
  colonne de gauche garde le message, le mode d'envoi et les actions. Le trou disparaît,
  l'aperçu reste visible pendant qu'on retouche le message — ce qui est justement son intérêt.
  Sur mobile, rien ne change : la carte reste au-dessus du champ, comme au wireframe S4.
- **Garde-fou** : la grille ne doit jamais réserver une piste qu'elle ne remplit pas. La classe
  passe sur une variable, pas sur une condition dupliquée.
- **Relecture de tous les écrans à 1280 et 1600 px**, captures à l'appui : accueil, les quatre
  étapes, les deux confirmations, la carte fermée et ouverte, les deux pages neuves. Tout vide
  constaté est soit comblé, soit justifié par écrit.

## Fichiers modifiés
| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `templates/components/Footer.html.twig` | modification | les trois blocs, le filet, la mention |
| `src/Twig/Components/Footer.php` | modification | les liens en propriétés typées, valeurs par défaut |
| `src/Controller/StaticPageController.php` | création | `/accessibilite` et `/a-propos` |
| `templates/static/accessibilite.html.twig` | création | la déclaration |
| `templates/static/a-propos.html.twig` | création | le projet et les données |
| `templates/static/layout.html.twig` | création | silhouette commune aux pages de texte (mesure de lecture, titres) |
| `templates/create/step.html.twig` | modification | la grille, et l'aperçu à l'étape 4 |
| `templates/create/_step_apercu.html.twig` | modification | la carte sort du flux sur `lg:` |
| `templates/styleguide/index.html.twig` | modification | le pied de page enrichi dans le catalogue |
| `tests/Controller/StaticPageControllerTest.php` | création | les deux pages : 200, titre, indexables, contenu attendu |
| `tests/Twig/Components/FooterTest.php` | création | les trois blocs, la mention, les liens, le contraste des classes |
| `tests/Controller/AccessibilityTest.php` | modification | les deux pages neuves entrent dans le parcours audité |
| `docs/02-design/spec.md` | modification | **D15** (pied de page étendu, écart au wireframe), §3 : les deux pages |
| `docs/04-test/strategie-de-tests.md` | modification | les nouveaux tests |
| `CLAUDE.md`, `README.md`, `docs/03-build/plan-de-realisation.md` | modification | avancement, renumérotation |

## Renumérotation
Cette étape s'insère avant « Tests et qualité ». Les suivantes décalent d'un rang :

| Avant | Après |
|---|---|
| 10 Tests et qualité | **11** |
| 11 Déploiement | **12** |
| 12 Portfolio | **13** |

Les renvois à mettre à jour, relevés par `grep` : `docs/05-deploy/deploiement.md`,
`docs/06-maintain/maintenance.md`, `docs/README.md`, `docs/01-plan/intent.md` (×2),
`docs/02-design/spec.md` (D4, D5), `docs/03-build/etape-05-email.md` (×2),
`etape-06-pdf.md`, `etape-08-ia.md`, `etape-09-accessibilite.md`, `CLAUDE.md`.

## Ordre des travaux
1. Renuméroter les étapes et leurs renvois, en un commit séparé du reste.
2. Écrire `/a-propos` et `/accessibilite` : contrôleur, silhouette, contenu. Le contenu
   d'abord — c'est lui qui dit ce que le pied de page doit lier.
3. Refaire le pied de page, et l'ajouter au styleguide.
4. Corriger la grille de l'étape 4 et déplacer l'aperçu.
5. Rendre chaque écran à 320, 768, 1280 et 1600 px, et les **regarder**. Combler ou justifier.
6. Étendre `AccessibilityTest` aux deux pages neuves ; écrire les deux tests neufs.
7. Vérifier les contrastes de toute couleur nouvelle, et les cibles de 44 px dans le pied de page.
8. Mettre à jour la spec, la stratégie de tests, `CLAUDE.md`, le README, le plan.

## Risques
- **Remplir pour remplir.** Un pied de page à quatre colonnes de liens morts est pire qu'un pied
  de page vide. Chaque lien doit mener à une page qui existe et qui sert. Si un bloc n'a qu'une
  entrée, il n'est pas un bloc.
- **Inventer des informations légales.** Déjà tranché plus haut : pas de faux éditeur, pas de
  faux hébergeur, pas de faux numéro. Le jour d'une vraie mise en ligne (étape 12), la question
  se reposera pour de bon.
- **Promettre une conformité qu'on n'a pas.** La déclaration doit dire « partiellement
  conforme » et nommer ce qui manque, sinon elle est fausse. L'audit est la source, pas
  l'optimisme.
- **Casser le tunnel en déplaçant l'aperçu.** `card-preview` met à jour l'aperçu à chaque
  saisie ; le déplacer dans l'`aside` à l'étape 4 ne doit pas rompre le lien avec le contrôleur,
  ni faire disparaître la carte sur mobile. Le parcours sans JavaScript doit rester entier.
- **Le pied de page sur la carte ouverte.** `/carte/{code}` est la page d'un destinataire qui ne
  connaît pas Vélin. Un pied de page bavard y détourne l'attention de la carte. À regarder
  spécialement : peut-être une version courte y suffit.
- **Un lien externe qui casse.** Le dépôt est `github.com/Tebayai/VelinGiftCard`, public
  aujourd'hui. S'il devient privé, le lien devient un cul-de-sac.

## Solutions écartées
- **Un pied de page riche uniquement sur l'accueil.** Deux pieds de page à maintenir, et la
  déclaration d'accessibilité introuvable depuis le tunnel — c'est-à-dire là où on en a besoin.
- **Mettre l'audit complet sur `/accessibilite`.** Il est écrit pour un développeur : méthode,
  ratios, noms de fichiers. La page publique dit ce qui concerne un visiteur et renvoie au
  dépôt pour le détail.
- **Élargir `max-w-6xl` pour remplir l'écran.** Le vide de l'étape 4 ne vient pas de la largeur
  du conteneur mais d'une piste de grille réservée pour rien. Élargir la mesure de lecture
  dégraderait le confort sans traiter la cause.
- **Ajouter une colonne « Nos thèmes » dans le pied de page.** Les trois thèmes ne sont pas des
  pages ; les lier mènerait au tunnel trois fois. Du bruit.
- **Une page « Contact » avec formulaire.** Un deuxième formulaire public à protéger, pour une
  marque fictive, sans personne au bout. La déclaration d'accessibilité indique une adresse de
  signalement, cela suffit.

## Preuve
Ce qui démontre que l'étape est faite :
- `symfony php bin/phpunit` au vert, avec `StaticPageControllerTest`, `FooterTest` et
  `AccessibilityTest` étendu aux deux pages neuves ;
- `/accessibilite` et `/a-propos` servies en 200, indexables, liées depuis **toutes** les pages ;
- les captures à 1280 et 1600 px de chaque écran, regardées : plus aucune piste de grille vide ;
- le rendu à 320 px du pied de page : trois blocs empilés, liens à 44 px, rien qui déborde ;
- les contrastes de toute couleur nouvelle calculés, et conformes ;
- le pied de page enrichi visible dans `/_styleguide`.

## Questions tranchées avant de coder
1. **Adresse de signalement** sur `/accessibilite` : les *issues* du dépôt GitHub. Rien à
   inventer, rien à maintenir, et aucune adresse personnelle exposée sur une page publique.
2. **Le pied de page sur `/carte/{code}`** : réduit à la marque, au lien « Accessibilité » et à
   la mention. Le destinataire vient voir sa carte, pas découvrir une arborescence. Le composant
   reçoit donc un mode `compact` — une réduction de contenu, pas une variante visuelle : c'est
   pourquoi un booléen suffit là où la charte demanderait un enum.
3. **Le lien vers le dépôt** : propriété du composant `Footer`, valeur par défaut en dur. Une
   variable d'environnement serait du réglage pour un réglage ; la propriété permet déjà de le
   changer à un seul endroit.
4. **L'étape 4** : la carte passe dans la colonne de droite, en position collante, comme aux
   étapes 1 à 3. La grille redevient identique sur les quatre étapes, et l'aperçu reste sous les
   yeux pendant qu'on retouche le message.


---

## Écarts au plan

**Le réagencement de l'étape 4 a été refait une fois.** La première version plaçait la carte
avant le formulaire dans le document et la remettait à droite par `grid-column`, pour n'avoir
qu'un seul rendu — le contrôleur `card-preview` visait des cibles uniques, et deux cartes en
auraient figé une. Le rendu à 320 px a montré le défaut : la carte passait **avant le stepper
et avant le titre de l'étape**, ce qui cassait la hiérarchie de la page.

Deuxième version, conservée : le contrôleur passe aux **cibles au pluriel**, et la carte est
rendue deux fois — dans le flux sous `lg:`, dans la colonne au-dessus — jamais les deux
visibles à la fois. Le DOM porte deux cartes, mais chaque palier garde l'ordre de lecture qui
lui convient, et aucun `order` CSS ne vient désynchroniser le visuel et le document.

**Les repères du pied de page sont nommés par `aria-label`, pas par `aria-labelledby`.**
L'analyse statique de l'étape 9, relancée sur les pages, a relevé deux identifiants dupliqués
sur `/_styleguide` : la page y montre le pied de page en plus du sien. Un identifiant rendu
deux fois n'en est plus un. L'intitulé visible devient donc décoratif (`aria-hidden`), et le
repère porte son nom lui-même.

**Pas de palier 1600 px distinct.** Le conteneur est en `max-w-6xl` : au-delà de 1152 px, la
page est centrée et ne change plus. Les rendus ont été faits à 320, 768 et 1280 px ; un
quatrième palier n'aurait rien montré de neuf.

**La spec a bien reçu une décision** (D15), contrairement à l'étape 9 : l'enrichissement du
pied de page est un écart assumé au wireframe, et le refus d'inventer des mentions légales est
un choix qui doit se retrouver.

## Vérifications passées
- `symfony php bin/phpunit` : **211 tests, 1318 assertions, OK**, dont `FooterTest` (6),
  `StaticPageControllerTest` (5) et `AccessibilityTest` étendu (11).
- Analyse statique de l'étape 9 relancée sur les quinze pages, `/a-propos` et
  `/accessibilite` comprises : **zéro constat**, après correction des identifiants dupliqués.
- Rendus regardés à 320 px et 1280 px : les quatre étapes, les deux pages neuves, l'accueil,
  la carte reçue, les confirmations. Plus aucune piste de grille vide à l'étape 4 ; à 320 px,
  l'ordre reste stepper, titre, carte, message.
- Pied de page réduit vérifié à l'écran sur `/carte/{code}?ouverte=1`.
- Contrastes des couleurs du pied de page : `beige-100` sur bordeaux profond 16,9:1,
  `or-clair` 9,25:1, `beige-100/80` 9,85:1, filet `or-clair/30` décoratif. Aucun texte en `or`.
- `lint:twig` (37 fichiers) et `lint:container` sans erreur.

## À signaler, hors périmètre
- Le lien « Code source » pointe vers un dépôt public. S'il passait en privé, il mènerait à
  une page d'erreur de GitHub : à revoir au déploiement (étape 12).
- La déclaration d'accessibilité porte une date en dur dans le gabarit. Elle devra être
  redatée à chaque nouvel audit — rien ne le rappellera automatiquement.
