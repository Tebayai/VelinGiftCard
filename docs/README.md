# Documentation Vélin : le cycle de développement

Le projet suit le *AI-native SDLC playbook* d'Anthropic : six étapes qui forment une boucle.
Chaque étape **se termine par un document versionné**, et l'étape suivante **commence par le lire**.
L'historique Git sert de trace : qui a demandé quoi, ce que Claude a produit, qui l'a validé.

```
 01 Plan ──▶ 02 Design ──▶ 03 Build ──▶ 04 Test ──▶ 05 Deploy ──▶ 06 Maintain
 intent.md    spec.md       plan.md      tests        REVIEW.md      incident
    ▲                                                                   │
    └─────────────── un incident ou une idée devient une nouvelle intention ┘
```

| Étape | Question | Document | État |
|---|---|---|---|
| [01 Plan](01-plan/) | Pourquoi et pour qui ? | [`intent.md`](01-plan/intent.md) | validé |
| [02 Design](02-design/) | Quoi, exactement ? | [`spec.md`](02-design/spec.md), [charte](02-design/Guide_de_style_velin.html), [wireframes](02-design/wireframes_velin.html) | validé |
| [03 Build](03-build/) | Dans quel ordre, avec quels fichiers ? | [`plan-de-realisation.md`](03-build/plan-de-realisation.md) + un plan par étape ([modèle](03-build/modele-plan-etape.md)) | étapes 1 et 2 faites |
| [04 Test](04-test/) | Comment prouve-t-on que ça marche ? | [`strategie-de-tests.md`](04-test/strategie-de-tests.md) | en continu |
| [05 Deploy](05-deploy/) | Comment ça part en ligne, et qui relit ? | [`deploiement.md`](05-deploy/deploiement.md), [`REVIEW.md`](../REVIEW.md) | à venir (étape 10 du plan) |
| [06 Maintain](06-maintain/) | Comment la démo reste-t-elle saine ? | [`maintenance.md`](06-maintain/maintenance.md) | à venir |

## Ce qui reste hors de `docs/`
- [`CLAUDE.md`](../CLAUDE.md) : le contexte que Claude lit à chaque session (une page).
- [`.claude/skills/velin-design/`](../.claude/skills/velin-design/SKILL.md) : les règles de design
  non négociables, chargées par Claude dès qu'il touche à un gabarit ou au CSS.
- [`REVIEW.md`](../REVIEW.md) : la politique de relecture des changements.
- [`README.md`](../README.md) : installer et lancer le projet.

## Une source de vérité par sujet
| Sujet | Source de vérité |
|---|---|
| Intention, périmètre | `docs/01-plan/intent.md` |
| Comportement attendu, modèle de données, routes | `docs/02-design/spec.md` |
| Couleurs, typographie, formes (charte figée) | `docs/02-design/Guide_de_style_velin.html`, reportée dans `tailwind.config.js` |
| Composants et leurs variantes | `/_styleguide`, rendu par le code |
| Écrans | `docs/02-design/wireframes_velin.html` |
| Ordre des travaux, avancement | `docs/03-build/plan-de-realisation.md` |
| Règles de design pour Claude | `.claude/skills/velin-design/SKILL.md` |

## Comment faire avancer le projet
1. **Une nouvelle idée ou un problème** : l'écrire dans `docs/01-plan/` (nouveau fichier
   `AAAA-MM-JJ-sujet.md` sur le modèle d'`intent.md`), le relire, le committer.
2. **La traduire en exigences** : compléter `spec.md` et signaler les contradictions avec la charte.
3. **Avant de coder une étape** : ouvrir Claude Code en mode plan avec la spec, produire
   `docs/03-build/etape-NN-sujet.md` depuis le modèle, le valider, le committer. Aucun code avant.
   Si l'implémentation s'écarte du plan, mettre le plan à jour dans le même commit.
4. **Coder et tester** : les tests prouvent le plan (section « Preuve »).
5. **Relire** selon `REVIEW.md` avant de fusionner.
