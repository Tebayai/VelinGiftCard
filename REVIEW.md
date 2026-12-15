# REVIEW.md : politique de relecture

Chaque changement est relu en trois passes avant d'être fusionné. Celui qui a écrit le code,
humain ou Claude, ne l'approuve pas lui-même.

## 1. Bugs
- Le comportement correspond à `docs/02-design/spec.md` et au plan de l'étape.
- Les tests de la section « Preuve » existent et passent ; aucun test n'a été affaibli.
- Rien n'est écrit en base avant la fin du tunnel ; `status` et les dates ne changent que via
  `scheduleFor()`, `unschedule()` et `markSent()`.

## 2. Sécurité
- Aucun secret dans le dépôt (`.env` ne contient que des valeurs par défaut).
- Le texte de l'IA et toute saisie utilisateur sont échappés dans Twig (pas de `|raw`).
- Le code public d'une carte n'est jamais déductible de l'id.
- Formulaires protégés par CSRF ; aucune route de travail (`/_styleguide`) visible en production.

## 3. Conformité à la charte et à l'accessibilité
Selon le skill [`velin-design`](.claude/skills/velin-design/SKILL.md) : tokens et non hex,
aucun dégradé, rayons `champ` et `carte`, `or` jamais en texte, animations lentes avec
`motion-reduce:animate-none`, label visible, focus visible, erreurs en texte et icône,
cibles de 44 px, nouvelles variantes ajoutées à `/_styleguide`.

## Gravité
- **Important** : un bug, une faille, une règle de la charte ou de l'accessibilité AA enfreinte.
  Bloque la fusion.
- **Remarque** : style, nommage, simplification possible. Ne bloque pas.
  Cinq remarques au plus par relecture : au-delà, garder les plus utiles.
