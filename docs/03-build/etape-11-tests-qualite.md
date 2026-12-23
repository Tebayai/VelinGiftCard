# Étape 11 : tests et qualité

**Statut** : brouillon · **Lit** : [`spec.md`](../02-design/spec.md),
[`strategie-de-tests.md`](../04-test/strategie-de-tests.md), [`REVIEW.md`](../../REVIEW.md),
ligne 11 du [plan de réalisation](plan-de-realisation.md)

## Objectif
Un code défendable en entretien : une analyse statique qui ne laisse rien passer, un style
appliqué par un outil plutôt que par la discipline, et des tests là où il n'y en a pas encore.

## Pourquoi cette étape existe

Les dix étapes précédentes ont produit 211 tests. Ils disent que l'application **fait** ce
qu'on attend. Ils ne disent rien sur ce que le code **promet** : un `?GiftCard` déréférencé
sans contrôle passe les tests tant qu'aucun test ne touche le cas nul. PHPStan lit les types,
pas les scénarios — il trouve ce qu'un test ne cherche pas.

Le second manque est social. « Le code est propre » n'est pas une affirmation vérifiable en
entretien ; `composer qualite` qui passe en est une.

## Ce que l'étape produit

### A. PHP CS Fixer — le style cesse d'être une opinion
Configuration `@Symfony` + `@PHP83Migration`, plus `declare_strict_types` (déjà posé dans
49 fichiers sur 50 de `src/` : l'outil finit le travail au lieu de le laisser au hasard).
Périmètre `src/` et `tests/`. Le fichier de cache va au `.gitignore`.

### B. PHPStan — l'analyse statique
Niveau **max**, avec `phpstan/phpstan-symfony` (comprend le conteneur, `$this->render()`,
les routes), `phpstan/phpstan-doctrine` (comprend les repositories et les relations) et
`phpstan/phpstan-phpunit` (comprend `assertInstanceOf()` comme un affinage de type).

**Pas de fichier de baseline.** Une baseline range les erreurs existantes dans un tiroir et
annonce « 0 erreur » en mentant. Chaque erreur est corrigée ; celles qui ne peuvent pas
l'être portent un `@phpstan-ignore` **sur la ligne concernée, avec sa raison écrite**. Si le
nombre d'exceptions dépasse la dizaine, c'est le niveau qui est à revoir, pas la règle.

### C. Les trous de test
29 fichiers de test pour 50 classes. Le compte n'a pas besoin d'atteindre 50 — un enum à
trois cas n'a rien à prouver. Mais trois trous comptent :

| Classe sans test | Pourquoi c'est un trou |
|---|---|
| `Service/CardCreator` | Le seul endroit qui écrit une carte en base. Le point le plus sensible du parcours. |
| `Service/CardSender` | Porte la décision D9 : « maintenant » = programmé à l'instant même. Rien ne la tient. |
| `Twig/FormErrorExtension` | `first_error()` et `error_summary()` rendent **toutes** les erreurs de **tous** les formulaires. Testé seulement de biais, par les contrôleurs. |

Et cinq composants rendus sans test direct : `Header`, `Icon`, `Loader`, `Textarea`,
`ThemeCard`. Ils sont peu risqués ; ils sont aussi rapides à couvrir.

### D. Une commande unique
`composer qualite` enchaîne : PHP CS Fixer (en vérification), PHPStan, `lint:twig`,
`lint:container`, PHPUnit. C'est la commande que le README affichera, et celle que l'étape 12
posera en intégration continue.

### E. Le nettoyage de `.env.dev`
Fichier supprimé. Il ne portait qu'un `APP_SECRET` de développement généré par Symfony Flex,
qui ne signait rien dans ce projet (CSRF *stateless*, aucune authentification, aucun
`UriSigner`). `.env` pose déjà `APP_SECRET=` vide et l'application démarre ainsi — vérifié.
La valeur reste dans l'historique au commit `f1100e6` : la retirer demanderait de réécrire
tout le dépôt, pour une clé qui ne protège rien. La clé de production viendra de
l'environnement de l'hébergeur, jamais d'un fichier versionné (étape 12).

## Fichiers modifiés

| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `.php-cs-fixer.dist.php` | création | Règles de style |
| `phpstan.dist.neon` | création | Niveau, périmètre, extensions |
| `composer.json` | modification | `require-dev` + scripts `qualite`, `fix`, `stan` |
| `.gitignore` | modification | Caches des deux outils |
| `.env.dev` | **suppression** | Voir E |
| `src/Kernel.php` | modification | `declare(strict_types=1)` par l'outil |
| `src/**` | modification | Corrections PHPStan et style |
| `tests/Service/CardCreatorTest.php` | création | Trou C |
| `tests/Service/CardSenderTest.php` | création | Trou C |
| `tests/Twig/FormErrorExtensionTest.php` | création | Trou C |
| `tests/Twig/Components/{Header,Icon,Loader,Textarea,ThemeCard}Test.php` | création | Trou C |
| `docs/04-test/strategie-de-tests.md` | modification | Outils et commande |
| `docs/03-build/plan-de-realisation.md` | modification | Étape 11 faite |
| `README.md`, `CLAUDE.md` | modification | `composer qualite` |

## Ordre des travaux

1. **Supprimer `.env.dev`** et vérifier que la suite passe toujours.
2. **Installer PHP CS Fixer**, écrire la configuration, lancer en `--dry-run --diff`, **lire
   le diff avant de l'appliquer**, puis appliquer. Suite de tests après : elle doit passer
   à l'identique.
3. **Installer PHPStan** et ses trois extensions, démarrer au niveau max, corriger. Si le
   nombre d'erreurs est ingérable d'un coup, monter niveau par niveau — mais arriver à max.
4. **Écrire les tests manquants**, en commençant par `CardCreator` et `CardSender`.
5. **Poser les scripts composer** et vérifier `composer qualite` de bout en bout.
6. **Mettre à jour la documentation.**

Les étapes 2 et 3 produisent de gros diffs mécaniques. Elles passent **avant** les tests
neufs pour que ceux-ci naissent déjà au bon format.

## Risques

- **Le diff de PHP CS Fixer noie la revue.** 80 fichiers réécrits, et un vrai changement
  perdu au milieu. *Parade* : le commit de style est séparé du reste, et la suite de tests
  passe avant et après, à l'identique.
- **PHPStan niveau max sur du code Symfony existant** peut sortir des centaines d'erreurs,
  dont beaucoup viennent du conteneur et de Doctrine. *Parade* : les extensions officielles
  d'abord, le comptage ensuite. Monter par paliers si nécessaire.
- **Corriger une erreur PHPStan en affaiblissant un type** (`mixed`, un `@var` menteur,
  un `@phpstan-ignore` posé pour avoir la paix) rendrait l'étape contre-productive. *Parade* :
  chaque `@phpstan-ignore` porte sa raison en commentaire ; ils se comptent à la relecture.
- **`declare_strict_types` change le comportement à l'exécution**, pas seulement la forme :
  un `int` passé là où une `string` est attendue levait un avertissement, il lèvera une
  erreur. *Parade* : c'est exactement ce qu'on veut, et la suite de tests le dira.
- **Aucun pilote de couverture** n'est installé (ni Xdebug, ni PCOV) : le taux de couverture
  ne sera pas mesurable. *Parade* : ne pas le promettre. Le plan vise des trous nommés, pas
  un pourcentage.

## Solutions écartées

- **Une baseline PHPStan.** Elle aurait permis d'annoncer le niveau max en une heure. Elle
  aurait aussi transformé la dette en décor. Écartée : voir B.
- **Installer Xdebug pour mesurer la couverture.** Il ralentit tout l'environnement de
  développement d'un facteur notable, pour un chiffre qui mesure les lignes exécutées, pas
  les cas pensés. Un test qui parcourt une méthode sans rien affirmer la « couvre ».
  Écartée : on nomme les trous à la main (section C).
- **Rector** pour moderniser automatiquement le code. Hors sujet à ce stade : le code est
  neuf et déjà en PHP 8.3. Écartée.
- **Psalm en plus de PHPStan.** Deux analyseurs qui se contredisent sur le même code, c'est
  deux fichiers de configuration et aucune décision. Écartée.
- **Réécrire l'historique git** pour effacer l'`APP_SECRET` de développement. Disproportionné
  pour une clé qui ne signe rien. Écartée : voir E.

## Preuve

Ce qui démontre que l'étape est faite :

- `composer qualite` passe de bout en bout, sans erreur ni avertissement.
- `vendor/bin/phpstan analyse` : **0 erreur au niveau max**, et le nombre de
  `@phpstan-ignore` est compté et justifié dans la section « Écarts au plan ».
- `vendor/bin/php-cs-fixer fix --dry-run` : aucun fichier à corriger.
- La suite de tests passe, avec **plus** de tests qu'au début de l'étape et aucun test
  affaibli ni supprimé — le compte avant et après est reporté ici.
- `CardCreator`, `CardSender` et `FormErrorExtension` ont chacun leur fichier de test.
- `git ls-files | grep env` ne renvoie plus que `.env` et `.env.test`.

Pas de vérification visuelle : l'étape ne touche à aucun gabarit, aucune classe Tailwind,
aucune animation. Si un gabarit changeait, c'est que l'étape aurait débordé.

## Écarts au plan

*(à remplir pendant la réalisation)*

## Vérifications passées

*(à remplir à la fin)*
