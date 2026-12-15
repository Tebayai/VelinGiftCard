# Modèle : plan d'une étape

Copier ce fichier en `etape-NN-sujet.md` (par exemple `etape-03-tunnel.md`).

Comment l'écrire : ouvrir Claude Code **en mode plan**, lui donner `../02-design/spec.md`, la
ligne de l'étape dans `plan-de-realisation.md` et les écrans concernés des wireframes. Itérer
jusqu'à ce qu'une personne qui n'a pas participé puisse réaliser l'étape avec ce seul document.
Le committer avant le premier commit de code. Si le code s'écarte du plan, mettre le plan à
jour **dans le même commit**.

Questions pour éprouver le plan : qu'est-ce qui peut casser ? Quelle tâche est la plus risquée ?
Quelles autres solutions ont été écartées, et pourquoi ?

---

# Étape NN : titre

**Statut** : brouillon | validé | fait · **Lit** : spec §…, wireframes S…

## Objectif
Une phrase, reprise du plan de réalisation.

## Fichiers modifiés
| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `src/…` | | |
| `templates/…` | | |
| `tests/…` | | |

## Ordre des travaux
1. …
2. …

## Risques
- …

## Solutions écartées
- …

## Preuve
Ce qui démontre que l'étape est faite :
- tests à écrire ou à faire passer : …
- vérifications manuelles (320 px, clavier, mouvement réduit, `/_styleguide`) : …
- nouvelles variantes ajoutées au styleguide : …
