# Étape 9 : Accessibilité et responsive

**Statut** : fait · **Lit** : [`../02-design/spec.md`](../02-design/spec.md) §4
(exigences non fonctionnelles) · la charte, section « Accessibilité » · le skill
[`velin-design`](../../.claude/skills/velin-design/SKILL.md) · tous les écrans des wireframes

## Objectif
Tenir le niveau AA : passer chaque page et chaque état au crible, à la machine puis à la main,
corriger ce qui est trouvé, et laisser une trace de ce qui a été vérifié.

## Ce que cette étape produit
Trois choses, et c'est volontairement plus que des correctifs :
1. **Un document d'audit**, `docs/04-test/audit-accessibilite.md` : la méthode, le périmètre,
   ce qui a été trouvé, ce qui a été corrigé, ce qui reste. Daté. Un audit sans trace ne vaut
   rien six mois plus tard, et c'est aussi la pièce qui se montre en entretien.
2. **Les correctifs** eux-mêmes.
3. **Des tests qui tiennent les règles** : une règle d'accessibilité vérifiée une fois se
   défait à la modification suivante. Ce qui peut s'exprimer en assertion le sera.

## Méthode

### Ce qui est passé à la machine
`axe-core` sur **chaque page et chaque état**, pas sur la page d'accueil seulement. La mécanique
est volontairement rustique et sans dépendance ajoutée au projet : la page est récupérée en
`curl` (avec le cookie de session pour le tunnel), ses adresses relatives passées en absolues,
`axe.min.js` injecté, puis Chrome sans interface rend le tout et `--dump-dom` rend le rapport.
Le script d'audit vit dans le dossier temporaire, pas dans le dépôt : ce n'est pas du code de
production, et le projet n'ajoute pas Node à sa chaîne.

**Lighthouse n'est pas lancé** : sa catégorie « accessibilité » *est* axe-core, en moins
complet (un sous-ensemble de règles). On lance axe directement. Les autres catégories de
Lighthouse (performance, SEO) sont hors du sujet de cette étape.

### Ce qui est passé à la main
- **320 px**, 390 px, 768 px et 1280 px sur chaque page : rien qui déborde, rien qui se coupe,
  cibles d'au moins 44 px.
- **Clavier** : ordre de tabulation, évitement en première cible, focus visible partout, aucun
  piège, et le focus après redirection (le `Stepper` le pose sur l'étape active ou sur le
  résumé d'erreurs).
- **Mouvement réduit** : chaque page rendue avec `--force-prefers-reduced-motion`. La règle du
  projet est qu'aucun contenu ne disparaît quand l'animation est coupée.
- **Contrastes** : les paires de tokens réellement employées, calculées et non estimées. La
  charte annonce des ratios ; on vérifie qu'ils sont tenus là où les couleurs se rencontrent
  vraiment, y compris les variantes en opacité (`text-beige-100/80`, `border-or-clair/30`).
- **Structure** : un seul `h1` par page, pas de niveau sauté, repères (`header`, `main`,
  `footer`, `nav` nommés), `lang`, légendes de groupes de champs, `aria-current`.

### Ce qui ne sera pas fait, et pourquoi
**Aucun lecteur d'écran n'est lancé.** Ni NVDA ni VoiceOver ne se pilotent depuis cet
environnement, et prétendre le contraire serait faux. Ce que l'audit peut affirmer à leur
place : les noms accessibles, les rôles et les relations sont ceux attendus, vérifiés dans le
balisage et tenus par des tests. Ce qu'il ne peut pas affirmer : comment tout cela *s'entend*
à l'oreille, dans l'ordre réel de lecture. **Cette passe reste à faire par une personne**, et
le document d'audit la listera telle quelle, avec le parcours à suivre.

## Périmètre : toutes les pages, tous les états
| Page | États passés |
|---|---|
| `/` | un seul |
| `/creer/theme` | vide, en erreur |
| `/creer/montant` | vide, montant libre, en erreur |
| `/creer/destinataire` | vide, en erreur avec résumé |
| `/creer/apercu` | message prêt, erreur de l'IA, plafond atteint, envoi programmé |
| `/creer/confirmation/{code}` | envoyée, programmée, enregistrée |
| `/carte/{code}` | fermée, ouverte |
| 404, page d'erreur générique | les deux |
| `/_styleguide` | la page entière : si le catalogue est propre, les composants le sont |

## Fichiers modifiés
Les correctifs ne sont pas connus d'avance — c'est le principe d'un audit. Ce qui est certain :

| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `docs/04-test/audit-accessibilite.md` | création | la trace de l'audit : méthode, constats, correctifs, reste à faire |
| `docs/04-test/strategie-de-tests.md` | modification | renvoi vers l'audit, nouveaux tests |
| `tests/Controller/AccessibilityTest.php` | création | les règles de structure, sur chaque page du parcours |
| `templates/`, `src/Twig/Components/` | modification | les correctifs |
| `docs/02-design/spec.md` | modification | une décision si l'audit en impose une |
| `CLAUDE.md`, `README.md`, `docs/03-build/plan-de-realisation.md` | modification | avancement |

## Ordre des travaux
1. Monter le harnais `axe` dans le dossier temporaire ; vérifier qu'il rapporte bien sur une
   page connue avant de lui faire confiance.
2. Passer les pages publiques (accueil, carte fermée, carte ouverte, 404, erreur générique).
3. Passer le tunnel, état par état, avec une session montée en `curl`.
4. Passer les trois confirmations et le styleguide.
5. Calculer les contrastes réellement employés, opacités comprises.
6. Relire l'ordre de tabulation et le focus de chaque page, au balisage.
7. Rendre chaque page en mouvement réduit et à 320 px, et les regarder.
8. **Trier** les constats : ce qui est corrigé ici, ce qui est renvoyé à une étape ultérieure
   avec sa raison. Un audit qui prétend tout corriger ment sur l'un des deux.
9. Corriger, et accrocher un test à chaque règle qui peut en porter un.
10. Écrire le document d'audit, mettre à jour le reste, vérifier que tout repasse.

## Risques
- **Croire la machine.** `axe` trouve une part des défauts, pas tous : il ne dit rien d'un
  ordre de lecture absurde, d'un libellé juste mais incompréhensible, ou d'un focus qui part au
  mauvais endroit. Zéro violation n'est pas un certificat. Le document le dira.
- **Le harnais fausse la page.** Une page récupérée en `curl` et rejouée depuis un fichier
  local n'est pas tout à fait la page servie : la barre de débogage est absente, les adresses
  sont réécrites, et un contrôleur Stimulus peut ne pas démarrer. Vérifier sur une page témoin
  que le rendu correspond avant d'en tirer des conclusions, et refaire à la main ce qui dépend
  de JavaScript.
- **Corriger pour faire taire l'outil.** Ajouter un `aria-label` pour éteindre une violation
  sans comprendre ce qu'elle dit, c'est aggraver. Chaque correctif doit s'expliquer en une
  phrase dans le document.
- **La dérive après coup.** C'est le vrai risque à six mois. D'où les tests : ce qui n'est pas
  tenu par une assertion ne sera pas tenu longtemps.
- **Le périmètre qui enfle.** Un audit fait apparaître des envies de refonte. Tout ce qui n'est
  pas un défaut d'accessibilité ou de responsive est noté et renvoyé, pas corrigé ici.

## Solutions écartées
- **Lighthouse** : sa catégorie accessibilité est axe-core en plus étroit, et le reste de
  l'outil ne traite pas ce sujet. Autant lancer axe.
- **Ajouter `axe` au projet** (dépendance, tâche de build, CI) : le projet n'a pas Node, et
  l'étape 10 décidera de ce qui va en intégration continue. Le harnais reste temporaire.
- **`pa11y`, `@axe-core/cli`** : même moteur, une installation Node en plus.
- **Un test par règle axe dans PHPUnit** : PHPUnit n'exécute pas de JavaScript et ne calcule
  pas de style. Les tests tiendront ce qui se lit dans le HTML rendu — structure, noms, rôles,
  relations — et c'est déjà ce qui se défait le plus vite.

## Preuve
Ce qui démontre que l'étape est faite :
- `docs/04-test/audit-accessibilite.md` : chaque page du tableau ci-dessus passée, chaque
  constat tranché (corrigé, ou renvoyé avec sa raison et son étape) ;
- **zéro violation `axe`** restante sur les pages du parcours, ou chacune justifiée par écrit ;
- `tests/Controller/AccessibilityTest.php` vert, et la suite entière avec lui ;
- les captures à 320 px et en mouvement réduit, regardées, pas seulement prises ;
- la passe au lecteur d'écran décrite et **explicitement laissée à faire** : c'est la limite
  honnête de cet audit.


---

## Écarts au plan

**axe-core n'a pas pu être exécuté.** Le harnais prévu au point 1 de l'ordre des travaux
demandait de lancer Chrome sans interface avec `--dump-dom` sur une page portant `axe.min.js`.
Trois tentatives ont été refusées par le garde-fou de l'agent. Le contournement n'a pas été
cherché : l'audit automatisé a été remplacé par une analyse statique écrite pour l'occasion
(bibliothèque standard de Python, aucune dépendance ajoutée), qui reprend les règles d'axe-core
ne demandant pas les styles calculés — structure, noms accessibles, relations `aria`, repères.

Pour ne pas prendre un silence pour un résultat, l'analyseur a d'abord été lancé sur une page
témoin volontairement fautive : il y a relevé ses dix-sept erreurs. Le « zéro constat » obtenu
ensuite sur les treize pages réelles est donc un verdict.

Ce que cette substitution fait perdre, et que le document d'audit consigne : les règles qui
exigent le rendu — contraste mesuré sur les pixels plutôt que calculé sur les tokens, taille
réelle des cibles, ordre de focus calculé. Les deux premières ont été couvertes autrement
(calcul des ratios sur les paires réellement employées, lecture des classes de dimension) ;
la troisième l'a été par relecture du balisage.

**Trois états du périmètre n'ont pas été passés séparément.** Sur `/creer/apercu`, les états
« erreur de l'IA » et « plafond de régénérations atteint » ont été audités à l'étape 8 sur
`/_styleguide#ia`, qui en est le catalogue ; la confirmation « enregistrée » (sortie PDF) partage
son gabarit avec les deux autres confirmations, auditées. La page d'erreur générique et la 404
ne sont servies que hors mode développement : elles sont couvertes par `AccessibilityTest` via
un client en `debug => false`, mais n'ont pas été regardées à l'écran.

**Une décision de conception n'a pas été nécessaire** : aucun constat n'a imposé de choix de
spec. `docs/02-design/spec.md` n'est donc pas modifié par cette étape.

**Un correctif sort du balisage.** La règle `[hidden] { display: none !important; }` est du CSS
personnalisé, que la charte n'accepte que justifié par écrit : la justification est en
commentaire dans `assets/styles/app.css`. Sans elle, un utilitaire de display l'emportait sur
`[hidden]`, et deux éléments censés être masqués restaient affichés — dont un bloc annoncé par
`role="status"`.

## Vérifications passées
- `symfony php bin/phpunit` : **198 tests, 1109 assertions, OK**, dont
  `AccessibilityTest` (9 tests, 337 assertions).
- Analyse statique des treize pages : **zéro constat**, après validation de l'analyseur sur une
  page témoin fautive (dix-sept erreurs relevées sur dix-sept).
- Contrastes calculés sur toutes les paires de tokens employées, opacités fondues : aucun texte
  sous 5:1, aucun élément porteur sous 3:1.
- Rendus regardés à 320, 768 et 1280 px, en mouvement réduit : accueil, carte fermée, carte
  ouverte, deux confirmations, les quatre étapes du tunnel, trois étapes en erreur, styleguide.
- Rendus regardés avec l'espacement de texte forcé (1.4.12) : aucune perte de contenu.
- Les quatre correctifs vérifiés à l'écran après coup, pas seulement au code.

## À signaler, hors périmètre
- **La passe au lecteur d'écran reste à faire par une personne.** C'est la limite principale de
  l'audit, et elle est écrite comme telle dans le document.
- Trois liens de même nom vers des destinations différentes subsistent dans `/_styleguide`
  (critère AAA 2.4.9). Page de travail, 404 en production. Noté, non corrigé.
