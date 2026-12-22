# Audit d'accessibilité et de responsive

Étape 9 du plan de réalisation. Objectif annoncé : **WCAG 2.1 niveau AA**, sur toutes les
pages publiques, de 320 px à 1280 px.

Les règles de structure vérifiées ici sont figées dans `tests/Controller/AccessibilityTest.php` :
l'audit est un instantané, le test est ce qui empêche la régression.

## Périmètre

Treize pages et états, soit tout ce qu'un visiteur peut atteindre :

| Page | États audités |
|---|---|
| Accueil (`/`) | — |
| Tunnel (`/creer/{etape}`) | les 4 étapes, et chacune après un refus de formulaire |
| Carte (`/carte/{code}`) | fermée, puis ouverte (`?ouverte=1`) |
| Confirmation (`/creer/confirmation/{code}`) | envoi immédiat, envoi programmé |
| 404 de marque | — |
| `/_styleguide` | page de travail, 404 en production ; auditée quand même |

Hors périmètre, et pour cause : **le PDF n'est pas accessible** — Dompdf ne balise pas le
document. C'est la page HTML qui porte l'accessibilité, et le PDF en est une copie imprimable.
L'e-mail suit ses propres règles (tables, styles en ligne) ; son texte de remplacement et son
contraste ont été vérifiés à l'étape 5.

## Méthode

Faute de pouvoir exécuter axe-core dans un navigateur depuis cet environnement (voir
« Ce qui n'a pas pu être fait »), l'audit a été mené en quatre passes indépendantes.

1. **Structure.** Les treize pages récupérées en HTTP, puis analysées : langue, titre, ordre et
   unicité des titres, identifiants uniques, textes de remplacement, libellé de chaque champ
   (y compris le `<label>` enveloppant des pastilles radio), `fieldset`/`legend`, nom accessible
   de chaque lien et bouton, `type` des boutons dans un formulaire, résolution de chaque
   référence `aria-*` et de chaque ancre, repères (`main`, `nav`), `tabindex` positif, élément
   focalisable dans un bloc masqué.
   L'analyseur a d'abord été passé sur une page témoin volontairement fautive : il y a relevé
   ses dix-sept erreurs. Un « rien à signaler » sur les vraies pages est donc un résultat, pas
   un silence d'outil.
2. **Contrastes.** Ratios WCAG calculés sur les paires de tokens réellement employées dans les
   gabarits, **opacités comprises** (une couleur en `/30` est d'abord fondue sur son fond).
   Tableau complet plus bas.
3. **Rendu.** Chaque page rendue à 320, 768 et 1280 px, en mouvement réduit
   (`prefers-reduced-motion`), et relue à l'œil : débordement horizontal, troncature,
   chevauchement, cible tactile.
4. **Espacement du texte (1.4.12).** Les pages rejouées avec `line-height: 1.5`,
   `letter-spacing: .12em`, `word-spacing: .16em` et `margin-bottom: 2em` forcés.

## Ce qui a été corrigé

### 1. `[hidden]` restait sans effet — *sérieux*

Preflight pose bien `display: none` sur `[hidden]`, mais un utilitaire de display (`flex`,
`grid`) a la même spécificité et passe après dans la feuille : il gagne. Deux conséquences,
toutes deux sur l'étape 4 :

- le `Loader` « Rédaction de votre message… » était **visible en permanence**, et comme il porte
  `role="status"`, un lecteur d'écran l'annonçait alors que rien ne se passait ;
- les champs **Date** et **Heure** restaient affichés en envoi immédiat, alors que
  `send_mode_controller.js` les masque — le contrôleur fonctionnait, le CSS l'ignorait.

Corrigé par une règle de base dans `assets/styles/app.css` (CSS personnalisé justifié en
commentaire, comme l'exige la charte) :

```css
[hidden] { display: none !important; }
```

Critères : **4.1.2** (nom, rôle, valeur) et **1.3.2** (ordre séquentiel cohérent).

### 2. Anneau de focus du navigateur sur le résumé d'erreurs — *mineur*

Après un formulaire refusé, `stepper_controller.js` place le focus sur le résumé d'erreurs
(`tabindex="-1"`). Chrome y dessinait alors son contour bleu par défaut, hors charte. Le titre
d'étape neutralisait déjà le sien ; le résumé ne le faisait pas.

Corrigé : `focus:outline-none` sur le résumé. Le bloc est hors de l'ordre de tabulation, il ne
reçoit le focus que par programme, et il est déjà encadré en rouge et annoncé (`role="alert"`) —
rien n'est perdu.

### 3. Soulignement des liens en `or` — *mineur*

Cinq endroits soulignaient le lien en `or` (#B8924A), soit **2,69:1** sur le fond beige. Dans le
stepper horizontal, ce soulignement est le *seul* indicateur de lien sur un texte en `encre`.
La charte réserve `or` au décoratif ; ici il portait de l'information.

Corrigé : `decoration-or-fonce`, soit **5,78:1**. Fichiers touchés : `Header.html.twig`,
`Stepper.html.twig` (×2), `_error_summary.html.twig`, `Button.php` (variante `link`).

Critère : **1.4.1** (utilisation de la couleur).

### 4. Débordement horizontal à 320 px dans `/_styleguide` — *mineur*

Le chemin `docs/02-design/Guide_de_style_velin.html` en `<code>` ne se coupait pas et poussait
la page hors de l'écran. Corrigé par `break-words` sur les `<code>` de la page.

Critère : **1.4.10** (redistribution).

## Ce qui reste, et pourquoi

**Liens de même nom vers des destinations différentes dans `/_styleguide`.** « Classique »,
« Noël » et « Anniversaire » y figurent deux fois chacun, une fois vers l'aperçu e-mail, une
fois vers l'aperçu PDF (critère 2.4.9, niveau AAA). Page de travail, fermée en production
(404), et le contexte visuel lève l'ambiguïté. Non corrigé : l'étiquette doublerait la longueur
d'une grille de démonstration sans servir personne.

**Deux steppers dans le DOM du tunnel.** À partir de `md:`, la barre horizontale et la liste
verticale coexistent, chacune avec son `aria-current="step"`. C'est voulu : l'horizontale porte
la progression, la verticale porte le titre et le formulaire. Sur mobile, seule la verticale
existe. Le texte `sr-only` « Étape N sur 4, en cours : » lève toute ambiguïté à la lecture.
Vérifié : jamais plus d'une étape courante par liste.

## Contrastes

Calculés sur les couleurs réellement rendues, opacités fondues sur leur fond.

### Texte — seuil AA 4,5:1

| Paire | Ratio | Niveau | Où |
|---|---|---|---|
| `encre` sur `beige-50` | 16,67:1 | AAA | corps de page |
| `encre` sur `beige-100` | 14,91:1 | AAA | surfaces, champs |
| `bordeaux` sur `beige-50` | 13,95:1 | AAA | liens, titres |
| `bordeaux` sur `beige-100` | 12,47:1 | AAA | liens sur surface |
| `beige-50` sur `bordeaux` | 13,95:1 | AAA | bouton principal |
| `beige-50` sur `bordeaux-profond` | 16,94:1 | AAA | carte, pied de page |
| `beige-100/80` sur `bordeaux-profond` | 9,85:1 | AAA | mention du pied de page |
| `or-clair` sur `bordeaux-profond` | 9,25:1 | AAA | texte doré de la carte |
| `or-clair` sur `bordeaux` | 7,62:1 | AAA | texte doré sur bordeaux |
| `bordeaux-profond` sur `or-clair` | 9,25:1 | AAA | bouton « Ouvrir ma carte » |
| `erreur` sur `beige-50` | 7,02:1 | AAA | messages d'erreur |
| `chaud` sur `beige-50` | 6,06:1 | AA | texte secondaire |
| `erreur` sur `beige-100` | 6,28:1 | AA | erreur sur surface |
| `succes` sur `beige-50` | 5,85:1 | AA | confirmation |
| `or-fonce` sur `beige-50` | 5,78:1 | AA | texte doré sur clair |
| `chaud` sur `beige-100` | 5,42:1 | AA | texte secondaire sur surface |
| `succes` sur `beige-100` | 5,23:1 | AA | confirmation sur surface |
| `or-fonce` sur `beige-100` | 5,16:1 | AA | texte doré sur surface |

Aucun texte sous 5:1. Le plus faible, `or-fonce` sur `beige-100`, garde 15 % de marge.

### Éléments porteurs d'information — seuil AA 3:1

| Paire | Ratio | Où |
|---|---|---|
| `bordeaux` sur `beige-50` | 13,95:1 | anneau de focus |
| `bordeaux` sur `beige-100` | 12,47:1 | anneau de focus sur surface |
| `or-clair` sur `bordeaux-profond` | 9,25:1 | anneau de focus sur la carte |
| `erreur` sur `beige-50` | 7,02:1 | bordure d'un champ refusé |
| `succes` sur `beige-50` | 5,85:1 | bordure de confirmation |
| `or-clair/70` sur `bordeaux-profond` | 5,08:1 | filet doré de la carte |
| `bordure` sur `beige-50` | 3,75:1 | bordure de champ, pastille non choisie, vignette de thème |

Les bordures atténuées (`bordure/30`, `/40`, `/60`, `or-clair/30`) tombent entre 1,40:1 et
2,06:1 et **ne satisfont pas** le 3:1 — elles en sont dispensées : chaque usage a été vérifié,
ce sont des séparateurs et des filets décoratifs (trait de l'en-tête, liaison du stepper, lignes
du récapitulatif, filets de la carte, séparateurs de sections du styleguide). Aucun ne porte
d'information ni ne délimite un contrôle. Tous les contours de contrôle — champs, pastilles
radio, cartes de thème — utilisent `bordure` plein, à 3,75:1.

`or` (#B8924A) reste à 2,69:1 : décoratif seulement, comme le dit la charte. Après le correctif
n° 3, il ne subsiste nulle part sur un élément porteur.

## Ce qui a été vérifié conforme

**Structure.** Zéro constat sur les treize pages. `lang="fr"`, un titre par page, un seul `h1`,
aucun niveau de titre sauté, identifiants uniques, un seul `<main>`, aucun `tabindex` positif.

**Clavier.** Lien d'évitement en première position, visible au focus, vers `main#contenu`.
Anneau de focus (`ring-2 ring-bordeaux`, ou `or-clair` sur fond sombre) sur chaque bouton, lien,
champ et pastille. Aucun piège : les seuls éléments focalisables hors du flux sont les cibles de
focus programmatique en `tabindex="-1"`. Les boutons radio restent de vrais `<input>` masqués en
`sr-only` — flèches du clavier et annonce de groupe sont celles du navigateur.

**Formulaires.** Libellé visible sur chaque champ. Erreurs données en texte **et** en icône,
jamais par la couleur seule, reliées au champ par `aria-describedby`, et résumées en tête de
formulaire dans un bloc `role="alert"` dont chaque ligne renvoie à son champ.

**Cibles tactiles.** 44 px minimum partout : boutons en `min-h-12` (48 px), pastilles radio en
`min-h-[44px]`, liens « Modifier » du stepper remontés à 44 px par une marge négative qui ne
décale pas la ligne.

**Mouvement.** Chaque `animate-*` est accompagné de `motion-reduce:animate-none`, sans exception
dans le dépôt. Rendus relus en mouvement réduit : rien ne reste invisible, les tracés SVG sont
visibles au repos. `scroll-behavior: smooth` est coupé sous `prefers-reduced-motion`.

**Redistribution (1.4.10).** Aucun défilement horizontal à 320 px sur aucune page, après
correction du styleguide. Un rendu à 1280 px zoomé à 400 % revient à 320 px : même résultat.

**Espacement du texte (1.4.12).** Avec les quatre propriétés forcées, aucune perte de contenu ni
de fonction : rien n'est coupé, rien ne se chevauche.

**Annonces dynamiques.** `role="alert"` sur les alertes (annoncé à l'apparition),
`role="status"` sur le `Loader` (annoncé sans interrompre la lecture).

**Sans JavaScript.** Le tunnel entier fonctionne : c'est le parcours de référence, Stimulus
n'ajoute que du confort. Les champs de date et d'heure, que `send_mode` masque en envoi
immédiat, restent alors visibles et le serveur les ignore — dégradation voulue, pas un défaut.

## Ce qui n'a pas pu être fait

**Lecteur d'écran.** Aucun essai avec VoiceOver, NVDA ou JAWS : impossible depuis cet
environnement. C'est la limite principale de cet audit. Les points à vérifier en priorité le
jour où ce sera possible : l'annonce du changement d'étape dans le tunnel, la lecture du résumé
d'erreurs après un refus, et l'annonce de la carte animée à l'ouverture.

**axe-core.** L'audit automatisé prévu au plan n'a pas pu être exécuté : les appels au
navigateur nécessaires ont été refusés par le garde-fou de l'agent. Il a été remplacé par les
quatre passes décrites plus haut, qui couvrent l'essentiel des règles d'axe-core applicables à
des pages statiques, mais pas celles qui exigent les styles calculés (contrastes mesurés sur le
rendu plutôt que sur les tokens, taille réelle des cibles, ordre de focus calculé). À relancer
si l'environnement le permet un jour.

**Pages d'erreur en rendu.** La 404 et la page générique ne sont servies que hors mode
développement ; elles ont été auditées par leur balisage (`AccessibilityTest` les couvre via
un client en `debug => false`) mais pas regardées à l'écran. Elles réutilisent la silhouette
commune et le composant `Button`, tous deux audités.

## Trace

Les règles de structure, la liaison des erreurs, le stepper et le lien d'évitement sont rejoués
à chaque exécution de la suite :

```bash
symfony php bin/phpunit tests/Controller/AccessibilityTest.php
```
