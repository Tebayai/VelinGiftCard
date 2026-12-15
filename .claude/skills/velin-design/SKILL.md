---
name: velin-design
description: Règles de design non négociables de Vélin (charte, Tailwind, accessibilité AA, animations). À appliquer dès qu'on crée ou modifie un gabarit Twig, un composant dans templates/components ou src/Twig/Components, des classes Tailwind, tailwind.config.js, assets/styles/app.css, une animation, un SVG, le modèle d'e-mail ou de PDF, ou la page /_styleguide.
---

# Règles de design Vélin

Source : la charte figée `docs/02-design/Guide_de_style_velin.html`, dont les tokens sont
reportés dans `tailwind.config.js`. Les écrans sont dans `docs/02-design/wireframes_velin.html`.
Ces règles ne se négocient pas : en cas de conflit avec une demande, le signaler au lieu de
l'enfreindre.

## Mise en page
- **Mobile first** : partir de 320 px, puis `sm:`, `md:`, `lg:`.
- **Tailwind en utilitaires uniquement.** Un CSS personnalisé n'est accepté que s'il est justifié
  par écrit en commentaire (seul cas actuel : `stroke-dasharray: 1` pour le tracé SVG).

## Couleurs
- **Aucun dégradé.** Aplats uniquement.
- **Utiliser les tokens, jamais de hex dans les templates.** Rôles :
  `bordeaux` (marque, boutons, focus), `bordeaux-profond` (carte, pied de page),
  `beige-50` (fond), `beige-100` (surfaces), `encre` (texte), `chaud` (texte secondaire),
  `or-clair` (illustration et texte sur bordeaux), `or-fonce` (texte doré sur fond clair).
- **`or` (#B8924A) est décoratif seulement** : 2,69:1 de contraste, jamais pour du texte ni une
  bordure porteuse d'information.

## Formes et typographie
- **Rayons** : `rounded-champ` (2 px) et `rounded-carte` (4 px). Pas de `rounded-lg`, ni
  `rounded-full` sauf pastilles du stepper.
- **Polices** : `font-titre` (Cormorant Garamond, graisse 500 minimum, 24 px minimum) et
  `font-corps` (Jost). Corps de texte 16 px minimum.

## Animations
- Lentes (300 à 700 ms), `ease-velin`, sans rebond.
- Toujours prévoir `motion-reduce:animate-none` : **rien ne doit rester invisible quand
  l'animation est coupée**. Un tracé SVG est visible au repos.

## Accessibilité AA
- Label visible sur chaque champ.
- Focus visible : `focus-visible:ring-2 ring-bordeaux`.
- Erreurs en texte **et** icône, jamais par la couleur seule ; résumé en haut du formulaire.
- Cibles tactiles de 44 px minimum.
- Stepper dans un `<ol>`, `aria-current="step"` sur l'étape active.

## Composants
- Gabarit dans `templates/components/`, classe PHP typée dans `src/Twig/Components/`.
- Variantes en enums PHP dans `src/Enum/` ; `mount()` accepte la forme courte
  (`variant="primary"`) et lève une erreur sur une valeur inconnue.
- Les classes Tailwind restent dans `src/Twig/Components/` ou dans les gabarits, jamais dans
  `src/Enum/`.
- **Toute nouvelle variante s'ajoute à `/_styleguide`**, le catalogue de référence des composants.

## Supports contraints
- **E-mail** : tables et styles en ligne, un PNG statique par thème ; ni SVG ni animation.
- **PDF** (Dompdf) : CSS simple, tables, largeurs fixes ; ni flex, ni grid, ni Tailwind moderne.

## Vérifier avant de rendre la main
- [ ] Aucun hex, aucun dégradé, aucun `rounded-lg` dans le diff.
- [ ] Aucun texte en `or` ; texte doré sur clair en `or-fonce`.
- [ ] Rendu correct à 320 px.
- [ ] Contenu visible avec `prefers-reduced-motion`.
- [ ] Navigation au clavier, focus visible partout.
- [ ] `/_styleguide` à jour.
