# Stratégie de tests : Vélin

Les tests ne sont pas une porte en fin de projet : chaque étape du plan apporte ses tests, et la
section « Preuve » de son plan dit lesquels.

## Lancer
```bash
symfony composer qualite                   # tout : style, analyse, lint, tests
symfony php bin/phpunit                    # la suite seule
symfony php bin/phpunit tests/Entity       # un dossier
symfony composer stan                      # l'analyse seule, pendant qu'on code
symfony composer fix                       # applique les corrections de style
```
Toujours via `symfony`, y compris pour composer : le `php` du PATH est en 8.2, et les
dépendances exigent 8.3. `composer qualite` lancé directement échoue sur ce contrôle.

## Les trois outils
| Outil | Configuration | Ce qu'il tient |
|---|---|---|
| PHPUnit | `phpunit.dist.xml` | Le comportement : 243 tests, 1874 assertions |
| PHPStan | `phpstan.dist.neon` | Les types, au **niveau max**, sur `src/` et `tests/`, extensions Symfony, Doctrine et PHPUnit |
| PHP CS Fixer | `.php-cs-fixer.dist.php` | Le style : `@Symfony`, `@PHP83Migration`, `declare(strict_types=1)` |

**Pas de fichier de baseline PHPStan.** Une baseline range les erreurs existantes dans un
tiroir et annonce « 0 erreur » en mentant. Le projet compte exactement **deux**
`@phpstan-ignore`, chacun sur sa ligne avec sa raison écrite : une assertion de dénombrement
dans `CardMotifTest` qui pose délibérément le nombre de thèmes à trois, et une assertion de
`RadioPillsTest` qui garde la cible tactile de 44 px contre une réécriture future. Au-delà
d'une dizaine, c'est le niveau qu'il faudrait revoir, pas la règle.

## Règles
- **Vérifier son travail** : une tâche n'est finie que si la suite passe. Si un test échoue,
  on corrige le code, pas le test.
- **Un bug commence par un test qui échoue**, écrit avant le correctif. Le correctif ne modifie
  pas ce test.
- **Ne jamais affaiblir une vérification** pour la faire passer (assertion retirée, test sauté).
  Si un test est faux, le dire et le corriger dans un commit séparé, justifié.
- Les fixtures sont validées par un test : leurs codes en dur restent valides.

## Ce qui est couvert
| Dossier | Ce qui est vérifié |
|---|---|
| `tests/Entity/` | état initial, format du code, transitions de statut (`scheduleFor`, `unschedule`, `markSent`) |
| `tests/Validator/` | contraintes par groupe d'étape (`STEP_THEME` … `STEP_MESSAGE`) |
| `tests/Service/` | `CodeGenerator` : douze caractères de l'alphabet, aucun caractère ambigu, reprise si le code est pris |
| `tests/Repository/` | recherche par code, `findDueForSending()` (échéance, ordre, limite) |
| `tests/DataFixtures/` | validité des fixtures et stabilité de leurs codes |
| `tests/Twig/Components/` | rendu et variantes des composants (`Button`, `Alert`, `TextField`, `RadioPills`) ; `RemainingComponentsTest` couvre les cinq derniers : `Icon` (hors de l'arbre d'accessibilité, taille relayée, nom inconnu qui échoue), `Loader` (texte conservé en mouvement réduit), `Header` (pas de `<nav>` vide), `Textarea` (erreur signalée autrement que par la couleur, aide et erreur liées), `ThemeCard` (vrai bouton radio, chaque thème nommé en toutes lettres) |
| `tests/Controller/` | `HomeControllerTest` : accueil en français, une seule action, carte de démonstration, page indexable, `canonical` et `og:image`, fichiers statiques présents ; `/_styleguide` : chaque composant s'affiche, chaque champ a un label visible, les erreurs sont reliées à leur champ ; **tunnel** (`CreateControllerTest`) : redirections entre étapes, parcours complet immédiat et programmé, dates passées, montants hors bornes, résumé d'erreurs, retour après « Modifier », rien en base avant la fin |
| `tests/Enum/` | `TunnelStep` : ordre, voisins, slugs, groupes de validation |
| `tests/Service/` (suite) | `CardDraft` (aller-retour en session, étapes terminées, accès), `FallbackMessage` (120 caractères au plus) |
| `tests/Twig/Components/StepperTest.php` | états terminé et actif, formes courtes, pastille active sans `or` |
| `tests/Twig/Components/GiftCardTest.php`, `CardMotifTest.php` | textes de remplacement, état animé et état au repos, `motion-reduce` sur chaque tracé |
| `tests/Controller/CardControllerTest.php` | page du destinataire : fermée puis ouverte, 404 sur code inconnu ou mal formé, aucune fuite de l'adresse e-mail, `noindex` |
| `tests/Service/CardMailerTest.php` | l'e-mail : destinataire et expéditeur, lien absolu, ni message ni montant dévoilés, mention du montant fictif dans les deux parties, image attachée et décrite, saisie utilisateur échappée, carte marquée envoyée |
| `tests/MessageHandler/` | `SendCardEmail` (idempotence, code inconnu), `SendDueCards` (échéance, ordre) |
| `tests/ScheduleTest.php` | la tâche de balayage existe et bat chaque minute |
| `tests/Service/CardPdfRendererTest.php` | le PDF : contenu et code formaté, rien de privé, texte échappé, une seule page avec les valeurs les plus longues, nom du fichier |
| `tests/Service/MessageGeneratorTest.php` | le message par l'IA, avec `MockHttpClient` : texte retenu, clé absente, panne réseau, 500, refus, réponse coupée, réponse vide, texte trop long, guillemets et retours à la ligne, bloc de réflexion ignoré, ce qui part vers l'API, détail libre désamorcé |
| `tests/Controller/ErrorPageTest.php` | les pages d'erreur en `debug => false` : 404 au ton de la marque, repli générique sur un 405, `noindex`, retour vers l'accueil, aucune fuite d'exception |
| `tests/Controller/StaticPageControllerTest.php` | `/a-propos` et `/accessibilite` : ce qui est fictif, ce qui part exactement vers le modèle et ce qui n'en part jamais, la conformité déclarée partielle, les manques nommés, la voie de signalement, pages indexables avec description et `canonical` |
| `tests/Twig/Components/FooterTest.php` | le pied de page : trois blocs et leurs cinq liens, repères nommés sans identifiant dupliqué, mode réduit de `/carte/{code}`, mention « marque fictive » dans les deux modes, cibles de 44 px, anneau de focus en or clair, aucun `or` sur du texte |
| `tests/Controller/AccessibilityTest.php` | les règles de structure sur chaque page du parcours (accueil, les 4 étapes, les 3 étapes refusées, carte fermée et ouverte, confirmation, 404) : langue, titre, un seul `h1`, aucun niveau sauté, identifiants uniques, `alt`, libellé de chaque champ, nom de chaque lien et bouton, `type` des boutons, références `aria-*` et ancres qui aboutissent, un seul `<main>`, `<nav>` nommés, aucun `tabindex` positif ; plus le résumé d'erreurs relié à ses champs, l'étape courante du stepper, le lien d'évitement, les deux pages de texte et le pied de page atteignable partout |

| `tests/Service/CardCreatorTest.php` | le seul écrivain en base : chaque choix conservé, code vide remplacé par un code tiré, deux cartes n'ont jamais la même adresse, brouillon vidé après l'écriture, carte neuve ni programmée ni envoyée |
| `tests/Service/CardSenderTest.php` | la décision D9 : « maintenant » écrit la date en base **avant** de mettre en file, le message ne porte que le code, et marquer la carte reste au worker |
| `tests/Twig/FormErrorExtensionTest.php` | `first_error()` et `error_summary()`, le seul chemin par lequel une erreur atteint l'écran : un seul message par champ, erreur générale sans `id`, générales avant les champs, champ sans `id` qui n'écroule pas le résumé, contenu inattendu ignoré |

## Accessibilité
L'audit de l'étape 9 — méthode, constats, correctifs, et ce qui reste à faire par une personne —
vit dans [`audit-accessibilite.md`](audit-accessibilite.md). Ce qui peut s'exprimer en assertion
y est accroché à `AccessibilityTest` ; le reste (contrastes calculés, rendus regardés, passe au
lecteur d'écran) est consigné dans le document.

## À venir, par étape du plan
| Étape | Tests prévus |
|---|---|
| 12 Déploiement | `composer qualite` en intégration continue, sur chaque poussée |
