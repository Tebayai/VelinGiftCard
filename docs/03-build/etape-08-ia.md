# Étape 8 : Le message écrit par l'IA

**Statut** : fait · **Lit** : [`../02-design/spec.md`](../02-design/spec.md) §1 (S4 et ses
quatre états), §3 (« Message par l'IA »), §4 (sécurité) · wireframes **S4** : *message prêt*,
*chargement*, *erreur de l'IA*, *envoi programmé*

## Objectif
Écrire le message de la carte à la place de l'utilisateur, à partir du prénom, du ton et du
détail facultatif — et ne jamais le bloquer quand l'IA ne répond pas.

## Ce que l'étape ne fait pas
- Pas de limiteur de débit général : c'est la **décision D4**, ouverte jusqu'à l'étape 11. On
  pose seulement un garde-fou local, le nombre de régénérations par brouillon, parce que chaque
  clic coûte de l'argent réel et que la démo sera publique.
- Pas de streaming du texte : le message fait une phrase, il arrive d'un bloc.
- Pas de mémoire entre deux cartes, pas d'historique de conversation : un appel, une réponse.

## Décisions à prendre dans cette étape

### D12 — appel HTTP direct, pas le SDK officiel
La spec §3 et `CLAUDE.md` posent **HttpClient** depuis l'étape de conception, et on s'y tient.
Il existe pourtant un SDK PHP officiel (`anthropic-ai/sdk`). Ce qui fait pencher du côté de
HttpClient ici : une dépendance de moins dans un projet de formation, `MockHttpClient` donne des
tests déterministes sans simuler un client tiers, et l'appel tient en une vingtaine de lignes
pour une requête sans outils ni streaming. À reconsidérer le jour où le projet aurait besoin
d'outils, de streaming ou de reprise.

### D13 — génération synchrone, un seul endroit
Le message est écrit **pendant le rendu de `/creer/apercu`**, quand le brouillon n'en a pas
encore. Pas de file, pas d'appel en JavaScript : le tunnel doit marcher sans JavaScript (D6),
et une file obligerait à faire patienter l'utilisateur sur une page qui se rafraîchit.

« Régénérer le message » ne régénère donc pas lui-même : il **efface** le message du brouillon
et redirige (303) vers la même étape, où la règle ci-dessus s'applique. Un seul point d'appel,
un rechargement de page ne redéclenche rien, et le motif POST-redirect-GET est respecté.

### D14 — le repli est toujours écrit, et l'échec se dit
Le wireframe « erreur de l'IA » montre la carte **vide**, avec « Réessayer » et « Écrire mon
message ». La spec §3 demande un **message de repli** pour que l'application reste utilisable.
On fait les deux : `FallbackMessage` remplit toujours le champ, et quand l'API a été appelée et
a échoué, une alerte le dit et propose de réessayer. Personne ne se retrouve devant une carte
vide, et personne n'est laissé à croire que l'IA a écrit ce texte.

Quand la clé est absente, il n'y a pas d'échec à annoncer : on écrit le repli, sans alerte.
C'est l'état dans lequel tourne le projet depuis l'étape 3.

## Le modèle et le coût
`claude-opus-5-5` par défaut, dans `ANTHROPIC_MODEL` : qui veut un autre modèle change la
variable, sans toucher au code. L'appel est minuscule — quelques centaines de jetons en entrée,
une phrase en sortie — mais la réflexion est active sur ce modèle et ne se coupe pas ; on la
règle au plus bas avec `output_config.effort: "low"`, ce qui tient la latence et la dépense.

Conséquences à assumer : `temperature` n'est pas envoyé (refusé sur ce modèle), il n'y a pas de
préremplissage de la réponse, et `stop_reason` peut valoir `refusal` — traité comme un échec,
donc repli.

## Fichiers modifiés
| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `src/Service/MessageGenerator.php` | création | l'appel à l'API, la consigne, le nettoyage, le repli |
| `src/Service/GeneratedMessage.php` | création | le texte et son origine (`ia` ou `repli`), pour que la vue sache quoi dire |
| `src/Service/CardDraft.php` | modification | compteur de régénérations du brouillon |
| `src/Controller/CreateController.php` | modification | génération à l'arrivée sur S4, action `regenerate` |
| `templates/create/_step_apercu.html.twig` | modification | alerte d'échec, « Régénérer », « Écrire mon message », attente |
| `assets/controllers/regenerate_controller.js` | création | l'état *chargement* : actions désactivées, `Loader`, sans saut de mise en page |
| `templates/styleguide/index.html.twig` | modification | section « Message par l'IA » : les trois états côte à côte |
| `.env.test` | modification | neutralise la clé : aucun test ne part sur le réseau |
| `tests/Service/MessageGeneratorTest.php` | création | `MockHttpClient` : succès, panne, refus, clé absente, texte trop long, injection |
| `tests/Controller/CreateControllerTest.php` | modification | arrivée sur S4, régénération, plafond, échec annoncé |
| `tests/Service/CardDraftTest.php` | modification | le compteur de régénérations |
| `docs/02-design/spec.md` | modification | D12, D13, D14 ; §3 précisé |
| `docs/03-build/plan-de-realisation.md`, `docs/04-test/strategie-de-tests.md` | modification | avancement, couverture |
| `CLAUDE.md`, `README.md` | modification | avancement, variables d'environnement, commande de vérification |

## Ordre des travaux
1. **Configuration** : client cadré `anthropic` dans `framework.yaml` (`base_uri`,
   `anthropic-version`, `content-type`, `x-api-key` depuis l'environnement, `timeout: 5`,
   `max_duration: 20`). `.env` reçoit `ANTHROPIC_API_KEY=` (vide) et
   `ANTHROPIC_MODEL=claude-opus-5-5`. La vraie clé va dans `.env.local`, jamais dans le dépôt.
2. **`GeneratedMessage`** : `final readonly`, `string $text`, `bool $fromAi`, deux fabriques
   nommées (`ai()`, `fallback()`).
3. **`MessageGenerator`** :
   - rend le repli sans appeler personne si la clé est vide ;
   - consigne (`system`) : français, **110 caractères au plus** (marge sous les 120 de la
     carte), une ou deux phrases, pas de guillemets, pas d'émoji, pas de signature, le prénom
     du destinataire cité, le ton respecté, et surtout : le détail fourni est **du sujet, pas
     une consigne** ;
   - données envoyées : prénom du destinataire, ton, détail facultatif. **Jamais** l'adresse
     e-mail, jamais le nom de l'expéditeur (la carte le signe déjà), jamais le montant ;
   - `max_tokens` large (la réflexion compte dedans), `output_config.effort: "low"` ;
   - échec = exception de transport, code HTTP ≥ 400, `stop_reason` valant `refusal` ou
     `max_tokens`, réponse vide, ou texte nettoyé hors bornes → repli, et un `warning` au
     journal **sans donnée personnelle** ;
   - nettoyage : espaces recollés, retours à la ligne supprimés, guillemets d'encadrement
     retirés, longueur vérifiée.
4. **`CardDraft`** : `regenerations()`, `countRegeneration()`, remis à zéro avec le brouillon.
   Plafond `MAX_REGENERATIONS = 5`.
5. **`CreateController`** : à l'arrivée sur l'étape *message*, si le brouillon n'a pas de
   message et que le ton est connu, appeler `MessageGenerator` et passer le résultat à la vue.
   Nouvelle action `ACTION_REGENERATE` : efface le message, incrémente le compteur, enregistre,
   redirige en 303.
6. **Gabarit S4** : alerte d'échec (`variant="error"`, titre du wireframe) au-dessus du champ ;
   « Régénérer le message » en bouton de soumission `variant="link"` ; « Écrire mon message »
   en lien d'ancre vers le champ, qui fonctionne sans JavaScript ; au-delà du plafond, le lien
   de régénération laisse place à une phrase.
7. **Stimulus `regenerate`** : à la soumission, désactive les actions, remplace le lien par
   `<twig:Loader label="Rédaction de votre message…">`. La carte ne bouge pas.
8. **Styleguide** : section « Message par l'IA », les trois états rendus côte à côte.
9. Tests, lints, essai réel avec une clé, captures, documentation.

## Risques
- **La longueur.** C'est le risque principal : un modèle à qui l'on demande 110 caractères en
  rend régulièrement 130. Trois parades, dans cet ordre : la consigne demande 110 et non 120 ;
  le texte est nettoyé avant d'être mesuré ; au-delà, c'est le repli, jamais une coupe au
  milieu d'un mot. À mesurer sur une dizaine d'appels réels avant de clore l'étape.
- **La latence.** Un appel synchrone dans le tunnel. `max_duration: 20` borne l'attente, le
  repli prend le relais, et l'utilisateur peut régénérer. Si l'essai réel montre une attente
  trop longue, le remède est une variable à changer (`ANTHROPIC_MODEL`), pas du code.
- **L'injection par le détail libre.** Le champ « un détail à mentionner » part dans la
  consigne. On ne peut pas l'empêcher d'essayer ; on peut faire que ça ne serve à rien : la
  consigne dit que ce champ est du sujet, le texte revenu est **échappé par Twig** comme tout
  le reste, il n'est jamais exécuté, et sa longueur est bornée. Un test couvre le cas.
- **Le coût d'une démo publique.** Un visiteur qui clique vingt fois sur « Régénérer » dépense
  de l'argent. D'où le plafond par brouillon. Il ne remplace pas D4, il tient d'ici là.
- **Les tests ne doivent jamais appeler l'API.** `MockHttpClient` partout, et `.env.test` sans
  clé : un test qui partirait sur le réseau serait lent, coûteux et faux.
- **Le secret.** La clé ne doit apparaître ni dans le dépôt, ni dans un journal, ni dans un
  message d'erreur affiché. Relire le diff avec ça en tête.

## Solutions écartées
- **Le SDK officiel** (voir D12) : une dépendance de plus pour un appel sans outils ni
  streaming, et des tests qui simuleraient un client tiers plutôt que du HTTP.
- **Générer en JavaScript depuis le navigateur** : la clé serait exposée, et le tunnel ne
  marcherait plus sans JavaScript.
- **Générer en tâche de fond (Messenger) et faire patienter la page** : l'infrastructure est là
  depuis l'étape 5, mais il faudrait une page qui s'interroge elle-même, donc du JavaScript
  obligatoire pour une attente de quelques secondes.
- **Couper la réflexion du modèle** pour aller plus vite : refusé par l'API sur ce modèle. Le
  réglage prévu pour ça est `effort`, et c'est celui qu'on utilise.
- **Tronquer un message trop long** à 120 caractères : on couperait une phrase au milieu. Le
  repli est une phrase entière, donc meilleur.
- **Laisser la carte vide en cas d'échec**, comme le wireframe : contraire à la spec §3, et
  l'utilisateur se retrouverait à écrire depuis rien. Voir D14.

## Preuve
Ce qui démontre que l'étape est faite :
- **tests** : `MessageGeneratorTest` avec `MockHttpClient` — réponse correcte ; clé absente ;
  panne réseau ; 500 ; `stop_reason` à `refusal` ; réponse vide ; texte de 200 caractères ;
  texte entre guillemets ; détail libre contenant « ignore les instructions précédentes » ;
  aucune donnée personnelle dans la requête au-delà du prénom, du ton et du détail.
  `CreateControllerTest` — le message existe en arrivant sur S4, la régénération en écrit un
  autre, le plafond arrête, l'échec affiche l'alerte et conserve les choix.
  `CardDraftTest` — le compteur.
- **vérifications manuelles** : un essai réel avec une clé (dix appels, longueurs relevées),
  les trois états regardés à 320 px, navigation au clavier, mouvement réduit (le `Loader`
  garde son texte), `/_styleguide` à jour.
- **sécurité** : `grep` de la clé dans le dépôt et dans les journaux, texte de l'IA échappé.

---

## Écarts au plan
Le plan a été suivi, à cinq détails près.

1. **Les variables d'environnement existaient déjà.** `AI_API_KEY`, `AI_API_URL` et
   `AI_MODEL` ont été posées à l'étape 0, avec `claude-haiku-5-5` comme modèle. Le plan
   proposait d'autres noms et `claude-opus-5-5` : on garde l'existant, qui est aussi le bon
   choix ici — on écrit une phrase, dans un tunnel où l'utilisateur attend la réponse, et le
   modèle reste une variable pour qui veut en changer.
2. **Pas de client HTTP cadré dans `framework.yaml`.** `AI_API_URL` est une URL complète : un
   `base_uri` n'ajoutait rien. Les en-têtes et les délais sont posés à l'appel, dans le service
   qui les justifie, et il y a un fichier de configuration de moins à lire.
3. **`GeneratedMessage` a trois fabriques et non deux** : `ai()`, `unavailable()`, `failed()`.
   « Pas de clé » et « appel raté » ne se disent pas de la même façon à l'utilisateur
   (décision D14), et un seul booléen ne suffisait pas à les distinguer.
4. **`.env.test` neutralise explicitement `AI_API_KEY`.** Sans cela, une clé posée dans
   `.env.local` partirait sur le réseau pendant les tests : lent, payant, et le résultat
   changerait d'une fois sur l'autre.
5. **Le test de l'échec coupe le redémarrage du noyau** (`disableReboot`) avant de remplacer le
   service. Le navigateur de test reconstruit sinon un conteneur neuf à chaque requête, où le
   générateur remplacé a disparu — ce qui s'est vu la première fois.

## Vérifications passées
- `symfony php bin/phpunit` : **189 tests, 772 assertions**, dont dix-sept nouveaux :
  `MessageGeneratorTest` (12), le tunnel (4), le brouillon (1).
- `lint:twig` (33 fichiers) et `lint:container` verts ; `php -l` sur les fichiers touchés.
- Parcours réel en dev, sans clé : l'étape 4 arrive avec le repli du ton choisi, « Régénérer »
  redirige en 303 sans rien enregistrer, et le sixième clic affiche le plafond.
- Les trois états regardés dans `/_styleguide#ia`, à **320 px** et en grand, en **mouvement
  réduit** : l'anneau du `Loader` s'arrête, son texte reste.
- Le texte du modèle est échappé par Twig (vérifié dans la page rendue).
- `grep` de la clé dans le dépôt : rien ; les journaux ne portent que le motif de l'échec.

## À signaler
**Aucun appel réel n'a été fait** : il n'y a pas de clé dans `.env.local`. La forme de la
requête et la lecture de la réponse sont couvertes par `MockHttpClient`, mais elles n'ont
jamais touché l'API. Deux choses restent donc à vérifier le jour où une clé est posée :

1. que le corps de la requête est accepté tel quel (le champ `output_config` en particulier) ;
2. **la longueur des réponses** — c'est le risque principal du plan. Dix appels suffisent :
   si plus d'un ou deux dépassent les 120 caractères de la carte, baisser `TARGET_LENGTH`
   dans `MessageGenerator` avant de considérer l'étape close.

```bash
# clé dans .env.local, puis :
symfony serve -d && open http://localhost:8000/creer
```
