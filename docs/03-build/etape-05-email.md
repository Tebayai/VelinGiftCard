# Étape 05 : e-mail et envoi programmé

**Statut** : fait · **Lit** : spec §1 (S4, S5, E1), §2, §3, §5 (D1, D7), §6,
wireframes S5 et E1 · **Skill** : [`velin-design`](../../.claude/skills/velin-design/SKILL.md)

## Contexte
Le tunnel (étape 3) et la carte animée (étape 4) sont faits, 131 tests passent. Ce qui existe
déjà et qui sert ici :

- `CardCreator::create()` : la carte entre en base à la fin du tunnel, avec son code.
  Elle en sort `draft`, ou `scheduled` si l'utilisateur a choisi une date (décision D7).
- `GiftCard::scheduleFor()`, `unschedule()`, `markSent()` : statut et dates changent ensemble.
- `GiftCardRepository::findDueForSending()` : écrit à l'étape 2 **pour cette étape-ci**, avec
  l'index `(status, send_at)`. Jamais appelé jusqu'ici.
- `src/Schedule.php` : squelette `#[AsSchedule]` du recipe, `stateful()` et
  `processOnlyLastMissedRun(true)` déjà posés, aucune tâche dedans.
- `config/packages/messenger.yaml` : transport `async` sur Doctrine, `failed` séparé,
  3 tentatives avec multiplicateur 2.
- `MAILER_FROM_EMAIL` et `MAILER_FROM_NAME` dans `.env` ; `MAILER_DSN` pointe Mailpit
  dans `.env.local`.
- `CardMotif` : les 3 motifs SVG. `Theme::illustrationLabel()` a été écrit à l'étape 4 en
  prévision du `alt` du PNG de l'e-mail ; il n'est encore utilisé nulle part.
- `templates/create/confirmation.html.twig` : dit aujourd'hui « L'envoi par e-mail n'est pas
  encore actif sur cette démonstration ». C'est cette phrase que l'étape 5 fait disparaître.

**Hors périmètre, mais à signaler** : `MessageGenerator` (le message écrit par l'IA, spec §3)
n'est porté par **aucune** étape du plan de réalisation — ni la 5, ni la 6, ni la 7.
`FallbackMessage` tient le rôle en attendant. À décider avant l'étape 7.

## Objectif
Envoyer la carte par e-mail, maintenant ou à la date choisie, et dire exactement sur la page de
confirmation ce qui va se passer.

## Conception

### Un seul chemin d'envoi
Tout envoi, immédiat ou programmé, passe par le même message Messenger et le même service.

```
fin du tunnel ─┬─ « Maintenant »  → scheduleFor(maintenant) ─┬→ dispatch SendCardEmail
               └─ « Programmer »  → scheduleFor(date)        │
                                                             │
Scheduler (toutes les minutes) → SendDueCards                │
        → findDueForSending(now) → dispatch SendCardEmail ────┘
                                                             ▼
                      SendCardEmailHandler → CardMailer::send() → markSent()
```

Trois raisons à ce dessin :

1. **La base porte l'intention, pas la file.** Une carte dont l'envoi est demandé est
   `scheduled` avec sa `sendAt`, qu'elle parte dans trois secondes ou le 24 décembre. Le
   Scheduler ramasse tout ce qui est dû et pas encore parti : si le worker était arrêté, si un
   message a été perdu, la carte repart au prochain passage. C'est exactement l'argument de la
   décision **D1** (« plus robuste qu'un `DelayStamp` si le worker redémarre »), appliqué aussi
   à l'envoi immédiat.
2. **Un seul code à tester.** `SendCardEmailHandler` est le seul endroit qui envoie.
3. **Le handler est idempotent** : une carte déjà `sent` sort immédiatement, sans second e-mail.

**Décision à ajouter à la spec (D9)** : *un envoi immédiat est un envoi programmé à l'instant
même*. Le statut `draft` garde alors son sens exact de la spec §2 — « enregistrée, aucun envoi
demandé » — et reste réservé aux cartes dont on n'a pris que le PDF (étape 6).

Conséquence à ne pas manquer : `GiftCard::validateSchedule()` refuse une `sendAt` passée, mais
cette contrainte vise la saisie de l'utilisateur (groupe `STEP_MESSAGE`). `scheduleFor(now)` est
appelé **après** la validation du formulaire, dans le service d'envoi ; aucune validation ne
s'exécute à ce moment. Un commentaire le dira sur place, c'est le genre de détail qui se perd.

### Le rendu de l'e-mail (E1)
Un seul modèle pour les trois thèmes, en **tables et styles en ligne**, largeur 600 px, d'après
le wireframe E1 :

| Zone | Contenu |
|---|---|
| Bandeau | « Vélin », or clair sur bordeaux profond |
| Visuel | le PNG du thème, 160 px, fond bordeaux cuit dans l'image, `alt` = `Theme::illustrationLabel()` |
| Titre | « Une attention de la part de {expéditeur} » — le même que la page R1 |
| Texte | « {Prénom}, {expéditeur} vous a préparé une carte cadeau. Elle s'ouvre en un clic. » |
| Bouton | « Découvrir ma carte » → `/carte/{code}` en URL absolue, carte **fermée** |
| Repli | « Le bouton ne fonctionne pas ? Copiez ce lien : … » en clair |
| Pied | « Vélin · marque fictive · projet de portfolio » **et** « Montant fictif : aucun paiement n'est rattaché à cette carte. » |

Le pied n'est pas décoratif : un e-mail qui annonce une carte cadeau de 50 € sans dire qu'elle
est fictive ressemble à un hameçonnage. La mention est obligatoire, dans le HTML **et** dans la
version texte.

**Le message de la carte n'est pas dans l'e-mail** : c'est la surprise de la page R1, et le
wireframe le dit (« un PNG par thème, sans le message »). Le montant non plus : l'e-mail annonce,
la carte montre.

Trois écarts aux règles de design, imposés par le support et à écrire en commentaire en tête du
gabarit :

- **Des hex au lieu des tokens.** Aucun client mail ne lit Tailwind. Les valeurs de la charte
  sont posées **une fois**, dans un `{% set couleurs = { … } %}` en tête du gabarit, avec le
  renvoi à la charte ; le reste du modèle n'utilise que ces variables.
- **Georgia au lieu de Cormorant Garamond.** Les polices distantes ne sont pas chargées par la
  plupart des clients. La pile `Georgia, 'Times New Roman', serif` est le repli déjà prévu dans
  `tailwind.config.js`.
- **Des tables, des attributs `bgcolor` et `width`.** Outlook ignore une bonne part du CSS.

Le reste des règles tient : contrastes de la charte (or clair sur bordeaux profond, 7,62:1),
corps à 16 px, `lang="fr"`, cible du bouton d'au moins 44 px de haut, texte lisible même si les
images sont bloquées.

**Une version texte** (`card.txt.twig`) accompagne le HTML : un e-mail sans partie texte part
plus facilement en indésirable, et c'est la seule version que lisent certains clients.

### Le PNG : trois images, fabriquées une fois
Le motif part en PNG parce que les clients mail ne lisent ni SVG ni animation (spec §6). Une
image par **thème**, pas par carte : rien de variable dedans, donc rien à rasteriser en
production.

- 320 × 320 px, affichées à 160 px (écrans à forte densité), fond bordeaux profond cuit dans
  l'image, motif en or clair ;
- rangées dans `assets/images/email/{classique,noel,anniversaire}.png`, versionnées ;
- **attachées à l'e-mail** (`embedFromPath()`, référence `cid:`) et non chargées depuis une URL :
  les images distantes sont bloquées par défaut dans beaucoup de clients, et l'adresse publique
  du site n'existe pas encore (étape 11) ;
- fabriquées depuis le composant `CardMotif`, pour qu'elles ne puissent pas diverger du site :
  une route de développement `/_styleguide/motif/{theme}` rend le motif seul sur un carré
  bordeaux, et Chrome en prend une capture.

```bash
symfony serve -d
for t in classique noel anniversaire; do
  "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --disable-gpu \
    --window-size=320,320 --screenshot="assets/images/email/$t.png" \
    "http://127.0.0.1:8000/_styleguide/motif/$t"
done
```

La commande est recopiée dans le plan **et** dans un commentaire en tête du gabarit d'e-mail :
si un motif change, les trois images sont à refaire, et rien d'autre ne le rappellera.

### La page de confirmation (S5)
Elle dit la vérité au moment où elle est rendue, et rien de plus :

| État de la carte | Titre | Phrase |
|---|---|---|
| `scheduled`, `sendAt` dans la minute | Votre carte part | {Prénom} la recevra dans quelques instants. |
| `scheduled`, date future | Votre carte est programmée | Elle sera envoyée à {Prénom} le {date} à {heure}, heure de Paris. |
| `sent` | Votre carte est partie | {Prénom} l'a reçue à {heure}. |

Le troisième cas arrive quand le worker a été plus rapide que le clic : la page est rechargeable
et le dit alors correctement. Les deux boutons du wireframe S5 sont posés : « Voir la carte »
(vers `/carte/{code}`, qui existe depuis l'étape 4) et « Créer une autre carte ». La pastille de
validation en tête reprend `<twig:Icon name="check">`.

### Configuration
- `DEFAULT_URI` passe de `http://localhost` à `http://localhost:8000` dans `.env`. Le lien de
  l'e-mail est construit **dans le worker**, hors requête HTTP : sans cela, le destinataire
  reçoit un lien vers `http://localhost/carte/…`. C'est le piège classique de l'e-mail asynchrone.
- `MAILER_DSN=null://null` dans `.env.test` : `.env.test` est chargé après `.env.local`, les
  tests ne doivent pas écrire dans Mailpit.
- `config/packages/test/messenger.yaml` : transport `async` en `in-memory://`. Les tests
  constatent ce qui est mis en file sans table ni worker, et le schéma de test (recréé depuis
  les entités) n'a pas besoin de `messenger_messages`.
- Une migration crée `messenger_messages` : le DSN porte `auto_setup=0` et la table doit exister
  en production. La base de développement l'a déjà reçue d'un `auto_setup` antérieur ; elle sera
  refaite à neuf (`doctrine:database:drop --force`, `migrate`, `fixtures:load`), les codes des
  fixtures sont stables.
- `Symfony\Component\Mailer\Messenger\SendEmailMessage` **sort** de la table de routage : l'envoi
  redevient synchrone *à l'intérieur* du handler, qui porte déjà l'asynchrone. Sans cela, le
  handler marquerait la carte `sent` alors que l'e-mail serait encore dans une seconde file, et
  une panne SMTP ne ferait rejouer que ce second message, sur une carte déjà marquée envoyée.

## Fichiers modifiés
| Fichier | Action | Pourquoi |
|---|---|---|
| `docs/03-build/etape-05-email.md` | création | ce plan, versionné avant le code |
| `src/Service/CardMailer.php` | création | construit l'e-mail, l'envoie, marque la carte envoyée |
| `src/Message/SendCardEmail.php` | création | « envoyer la carte {code} », l'unité de travail |
| `src/MessageHandler/SendCardEmailHandler.php` | création | charge la carte, sort si elle est déjà partie, appelle `CardMailer` |
| `src/Message/SendDueCards.php` | création | « balaie les cartes dues », message du Scheduler |
| `src/MessageHandler/SendDueCardsHandler.php` | création | `findDueForSending()` puis un `SendCardEmail` par carte |
| `src/Schedule.php` | modification | `RecurringMessage::every('1 minute', new SendDueCards())` |
| `src/Controller/CreateController.php` | modification | fin du tunnel : demander l'envoi |
| `src/Controller/StyleguideController.php` | modification | aperçu de l'e-mail et rendu du motif seul, hors production |
| `templates/email/card.html.twig` | création | E1, tables et styles en ligne |
| `templates/email/card.txt.twig` | création | version texte |
| `templates/styleguide/motif.html.twig` | création | le motif seul sur carré bordeaux, source des PNG |
| `templates/styleguide/index.html.twig` | modification | section « E-mail » : les 3 thèmes en lien |
| `assets/images/email/*.png` | création | 3 images, fabriquées par la commande ci-dessus |
| `templates/create/confirmation.html.twig` | modification | S5 : trois états, « Voir la carte » |
| `migrations/VersionNNN.php` | création | table `messenger_messages` |
| `config/packages/messenger.yaml` | modification | routage de `SendCardEmail`, `SendEmailMessage` retiré |
| `config/packages/test/messenger.yaml` | création | transport `in-memory` en test |
| `.env`, `.env.test` | modification | `DEFAULT_URI`, `MAILER_DSN` de test |
| `tests/Service/CardMailerTest.php` | création | voir « Preuve » |
| `tests/MessageHandler/*Test.php` | création | voir « Preuve » |
| `tests/Controller/CreateControllerTest.php` | modification | fin du tunnel et confirmation |
| `tests/ScheduleTest.php` | création | la tâche récurrente existe |
| `docs/02-design/spec.md` | modification | décision D9 |
| `docs/03-build/plan-de-realisation.md`, `CLAUDE.md`, `README.md` | modification | avancement, commande du worker |

## Ordre des travaux
1. Committer ce plan.
2. Configuration et migration : `DEFAULT_URI`, `.env.test`, transport de test, table
   `messenger_messages`, base de développement refaite. Les 131 tests restent verts.
3. Le gabarit d'e-mail avec des données de démonstration, vu dans le navigateur par la route
   d'aperçu, puis les trois PNG.
4. `CardMailer` et son test : un e-mail complet part vers Mailpit, la carte passe à `sent`.
5. `SendCardEmail` et son handler (idempotence comprise), routé en `async`.
6. `SendDueCards`, son handler, la tâche du Scheduler ; vérification avec une carte datée dans
   une minute, worker lancé.
7. Branchement de la fin du tunnel et page de confirmation S5.
8. Styleguide, documentation, relecture selon `REVIEW.md`, `symfony php bin/phpunit`.

## Écarts au plan
Constatés pendant la réalisation, consignés ici comme le demande le cycle :

- **`assets/images/email/` a été renommé `assets/images/motifs/` à l'étape 6** : le PDF a besoin
  des mêmes images. Le dossier ne dépend plus de l'usage.

- **Un service `CardSender` en plus.** Le plan mettait le `scheduleFor(maintenant)` et le
  dispatch dans `CreateController`. C'est de la logique métier : elle est partie dans
  `src/Service/CardSender.php`, le contrôleur n'a plus qu'un `if`.
- **La source des PNG est un document SVG, pas une page HTML.** En développement, la barre de
  débogage s'injecte dans **toute** réponse HTML : elle serait apparue dans la capture. Elle ne
  s'injecte pas dans une réponse `image/svg+xml`, d'où la route `/_styleguide/motif/{theme}.svg`.
  Avantage de bord : la capture ne dépend plus ni de la feuille Tailwind compilée, ni du gabarit
  de base.
- **PNG de 640 × 640 affichés à 220 px**, au lieu de 320 × 320 affichés à 160 px. Chrome en mode
  sans fenêtre refuse les fenêtres de moins de 500 px de large (constaté à l'étape 4), et une
  image d'aplat traversée de traits fins pèse 12 ko à cette taille : autant la donner nette sur
  les écrans à forte densité.
- **`GiftCard::isDue()`** ajouté à l'entité : les trois états de la page de confirmation en
  avaient besoin, et la méthode dit exactement ce que sélectionne `findDueForSending()`.
  La ligne « Envoi » du récapitulatif affiche alors « Envoi immédiat », comme le wireframe S5,
  plutôt que le libellé du statut.
- **La pastille de validation est un carré** (`rounded-carte`) et non le rond du wireframe :
  la charte réserve `rounded-full` aux étapes du stepper.
- **Le test « les trois PNG existent »** est dans `CardMailerTest` et non dans le test du
  styleguide : c'est le service qui connaît le chemin des images.
- **Un test de plus** : une date d'été saisie en hiver (`testASummerDateKeepsItsParisHour`).
  Le risque de fuseau était écrit dans le plan sans test en face.

## Risques
- **Le worker n'est pas lancé** : rien ne part, et rien ne le dit à l'écran. C'est le
  fonctionnement normal d'une file, mais c'est déroutant en démonstration. La commande est dans
  `CLAUDE.md` et sera rappelée dans le `README.md` ;
  `symfony console messenger:consume scheduler_default async -vv`.
- **Le lien de l'e-mail** construit hors requête HTTP : traité par `DEFAULT_URI`, et un test
  vérifie que le HTML contient bien `http://localhost:8000/carte/{code}`. C'est le défaut le
  plus probable de l'étape, et le plus invisible en local.
- **Double envoi.** Entre le `SendCardEmail` immédiat et un balayage du Scheduler, deux messages
  peuvent viser la même carte. Le garde-fou est le test `isSent()` en tête du handler, avec un
  worker qui consomme les messages un par un. Avec plusieurs workers en parallèle, la course
  redeviendrait possible : à retenir pour l'étape 11, où un seul worker suffit largement.
- **Les tentatives de Messenger** : trois, avec multiplicateur 2. Un SMTP en panne fait donc
  trois e-mails potentiels si l'échec survient *après* la remise. Risque accepté : l'alternative
  (marquer `sent` avant l'envoi) perd des cartes, ce qui est pire que d'en doubler une.
- **Le rendu dans les vrais clients mail** ne sera pas vérifié : pas de compte Litmus, et la
  marque est fictive. On s'en tient aux règles qui tiennent partout (tables, styles en ligne,
  600 px, pas de fond en image) et à une relecture dans Mailpit, qui montre le HTML brut, la
  version texte et les pièces jointes.
- **Les PNG peuvent diverger des motifs SVG.** Rien ne le détectera automatiquement : un test
  vérifie au moins que les trois fichiers existent et sont lisibles, et la commande de
  fabrication est écrite en tête du gabarit.
- **Le fuseau.** `sendAt` est écrit dans le fuseau du serveur, saisi à l'heure de Paris,
  réaffiché à l'heure de Paris. Un test couvre une carte programmée à cheval sur un changement
  d'heure ; sinon le destinataire reçoit sa carte de Noël avec une heure d'écart.
- **Données personnelles** : l'adresse du destinataire n'apparaît que sur la page de
  confirmation (déjà le cas) et dans l'enveloppe de l'e-mail. Jamais dans une URL, jamais dans
  un journal : le handler journalise le **code**, pas l'adresse.

## Solutions écartées
- **`DelayStamp` sur le message** plutôt qu'un statut en base : écarté par la décision D1 ; un
  redémarrage du worker perdrait les envois en attente.
- **Un statut `queued` de plus** entre `draft` et `sent` : la spec en définit trois, et
  « programmé à l'instant même » dit déjà la même chose sans toucher au modèle.
- **Marquer la carte envoyée au moment du dispatch** : la page de confirmation dirait « partie »
  pour un e-mail jamais sorti.
- **Envoyer dans la requête HTTP**, sans file : la soumission du formulaire attendrait le SMTP,
  et une panne de l'e-mail casserait la fin du tunnel. Messenger est au programme de la spec §3.
- **`twig/cssinliner-extra`** : une dépendance pour mettre en ligne quatre-vingts lignes de
  style déjà écrites en ligne. L'inliner se justifie quand le modèle est gros ou partagé.
- **Une image distante** (`absolute_url(asset(…))`) plutôt qu'une pièce jointe `cid:` : image
  bloquée par défaut chez beaucoup de destinataires, et il faut une adresse publique.
- **Un PNG par carte**, message et montant compris, rendu à la volée : il faudrait un
  rasteriseur sur le serveur, et la carte perdrait son animation, qui est le projet.
- **Le PDF en pièce jointe** : c'est l'étape 6, et le wireframe E1 ne le montre pas.

## Preuve
Tests (`symfony php bin/phpunit`, les 131 existants restent verts) :
- `tests/Service/CardMailerTest.php` :
  - un e-mail part, vers l'adresse du destinataire, avec l'expéditeur de `MAILER_FROM_*` ;
  - le sujet est « Une attention de la part de Julien » ;
  - le HTML contient le lien absolu `http://localhost:8000/carte/{code}` **et** le même lien en
    clair ; il ne contient ni le message de la carte, ni le montant ;
  - le HTML et le texte contiennent la mention du montant fictif ;
  - l'image est attachée en ligne et son `alt` est `Theme::illustrationLabel()` ;
  - un nom d'expéditeur ou un prénom contenant `<script>` ressort échappé (contenu non fiable,
    spec §4) ;
  - après l'envoi, la carte est `sent` et `sentAt` est renseignée.
- `tests/MessageHandler/SendCardEmailHandlerTest.php` : un code inconnu ne lève rien et n'envoie
  rien ; une carte déjà `sent` n'est pas renvoyée ; une carte `scheduled` part.
- `tests/MessageHandler/SendDueCardsHandlerTest.php` : une carte due est dispatchée, une carte
  programmée plus tard ne l'est pas, une carte `draft` ou `sent` non plus ; l'ordre est le plus
  ancien d'abord.
- `tests/ScheduleTest.php` : la planification contient une tâche `SendDueCards` toutes les minutes.
- `tests/Controller/CreateControllerTest.php` : en finissant le tunnel avec « Maintenant », la
  carte est `scheduled` à l'instant et **un** `SendCardEmail` est en file ; avec « Programmer »,
  la carte porte la date choisie et **rien** n'est en file ; la confirmation affiche le bon
  titre dans les trois états et propose « Voir la carte ».
- `tests/Controller/StyleguideControllerTest.php` : l'aperçu de l'e-mail répond pour les trois
  thèmes ; les trois PNG existent.

Vérifications manuelles (`symfony serve -d`, `mailpit`, worker lancé) :
- parcours complet avec « Maintenant » : l'e-mail arrive dans Mailpit en quelques secondes, le
  motif s'affiche, le bouton ouvre la carte fermée, la carte passe à `sent` ;
- images bloquées (Mailpit montre la version texte et le HTML sans images) : l'e-mail reste
  compréhensible et le lien reste cliquable ;
- parcours avec une date dans deux minutes : la carte reste `scheduled`, puis part toute seule ;
- worker arrêté pendant l'envoi immédiat, relancé ensuite : la carte part quand même, en une
  seule copie ;
- la page de confirmation aux trois états, à 320 px, au clavier ;
- `/_styleguide` : section « E-mail » à jour, les trois aperçus s'ouvrent.
