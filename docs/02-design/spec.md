# Spécification : Vélin

**Statut** : validée · **Lit** : [`../01-plan/intent.md`](../01-plan/intent.md) ·
**Alimente** : [`../03-build/plan-de-realisation.md`](../03-build/plan-de-realisation.md)

Documents de design associés, dans ce dossier :
- [`Guide_de_style_velin.html`](Guide_de_style_velin.html) : **charte de marque, figée**
  (couleurs, typographie, formes, principes). Ses tokens sont reportés dans `tailwind.config.js`.
- [`wireframes_velin.html`](wireframes_velin.html) : les écrans S0 à S5, R1, R2, E1, P1 et
  les variantes desktop, avec leurs états (erreur, chargement, envoi programmé).
- Le catalogue des composants est la page `/_styleguide`, rendue par le code : toute nouvelle
  variante s'y ajoute.
- Les règles de design applicables au code sont dans le skill
  [`velin-design`](../../.claude/skills/velin-design/SKILL.md).

## 1. Parcours
| Écran | Route | Contenu | Composants |
|---|---|---|---|
| S0 Accueil | `/` | Une promesse, un seul bouton « Créer une carte », la carte en démonstration | Header, Button, GiftCard, Footer |
| S1 Thème | `/creer/theme` | Classique, Noël, Anniversaire ; « Continuer » désactivé tant que rien n'est choisi | Stepper, ThemeCard |
| S2 Montant | `/creer/montant` | 25, 50, 100, 200 € ou « Autre montant » de 10 à 500 € | Stepper, RadioPills, TextField |
| S3 Destinataire | `/creer/destinataire` | Prénom et e-mail du destinataire, prénom de l'expéditeur, ton, détail facultatif | TextField, Textarea, RadioPills, Alert |
| S4 Aperçu et envoi | `/creer/apercu` | Carte animée, message de l'IA modifiable, envoi maintenant ou programmé, PDF | GiftCard, Textarea, Loader, Alert, Button |
| S5 Confirmation | `/creer/confirmation/{code}` | Ce qui va se passer, avec la date exacte si l'envoi est programmé | Button |
| R1 Carte du destinataire | `/carte/{code}` | Carte fermée ; « Ouvrir ma carte » mène à `/carte/{code}?ouverte=1`, qui montre la carte animée (et le PDF à partir de l'étape 6) | GiftCard, Button |
| R2 Introuvable | `/carte/{code}` inconnu | 404 au ton de la marque, une seule issue | Button |
| E1 E-mail | — | Tables et styles en ligne, un PNG statique par thème, lien de secours en clair | — |
| P1 PDF | `/carte/{code}/pdf` | A5 paysage (210 × 148 mm), version statique, code affiché `K7M2-QX9T-PA4B` | — |

`/creer` redirige vers la première étape incomplète ; viser par l'URL une étape dont une
précédente est incomplète redirige vers celle-ci.

**Stepper** : vertical sur mobile, les étapes terminées se replient en une ligne avec « Modifier ».
À partir de `md:`, horizontal, une étape à la fois, aperçu en direct collant à droite.

**États de S4** (tous dessinés dans les wireframes) :
- *message prêt* : carte animée, message modifiable, « Régénérer le message » ;
- *chargement* : la carte garde sa forme (pas de saut de mise en page), actions désactivées ;
- *erreur de l'IA* : « Réessayer » ou « Écrire mon message » ; les choix sont conservés,
  l'utilisateur n'est jamais bloqué ;
- *envoi programmé* : champs date et heure natifs, heure de Paris, le bouton devient
  « Programmer l'envoi ».

## 2. Modèle de données : entité `GiftCard`
| Champ | Type | Règle |
|---|---|---|
| id | int | clé primaire, jamais exposée |
| code | string(12), unique | public, non devinable |
| theme | enum `Theme` | `classique`, `noel`, `anniversaire` |
| amount | int | euros, 10 à 500, fictif |
| recipientFirstName | string | obligatoire, 80 car. max |
| recipientEmail | string | obligatoire, e-mail valide, 180 car. max |
| senderName | string | obligatoire, 80 car. max, signe la carte |
| tone | enum `Tone` | `chaleureux`, `complice`, `solennel` |
| extraDetail | text, nullable | détail libre pour l'IA, 200 car. max |
| message | text | généré par l'IA puis éditable, **120 caractères max** |
| status | enum `CardStatus` | `draft`, `scheduled`, `sent` |
| sendAt | datetime, nullable | envoi programmé |
| sentAt | datetime, nullable | |
| createdAt | datetime | |

Règles métier :
- La carte n'est écrite en base **qu'à la fin du tunnel** ; pendant les quatre étapes elle vit
  en session. `draft` signifie « enregistrée, pas encore envoyée » (par exemple une carte dont
  on n'a pris que le PDF).
- Les contraintes sont réparties en groupes, un par étape : `STEP_THEME`, `STEP_AMOUNT`,
  `STEP_RECIPIENT`, `STEP_MESSAGE`. Chaque formulaire ne valide que son groupe. Le groupe
  `Default` porte `UniqueEntity` sur `code`.
- `status` et les dates changent ensemble via `scheduleFor()`, `unschedule()` et `markSent()` :
  un `scheduled` sans date est impossible.

## 3. Exigences fonctionnelles
- **Code de la carte** : 12 caractères tirés avec `random_int()` dans un alphabet de 30 signes,
  sans caractères ambigus (0, 1, I, L, O, U). Jamais déductible de l'id. L'unicité est garantie
  par l'index unique ; la boucle de reprise n'est qu'un filet.
- **Message par l'IA** (`MessageGenerator`, HttpClient) : à partir du prénom, du ton et du détail
  facultatif. Clé dans `.env.local`. Si la clé est vide ou si l'API échoue : message de repli,
  l'application reste utilisable. Ce qui part vers l'API s'arrête là : **jamais** l'adresse
  e-mail du destinataire, jamais le nom de l'expéditeur (la carte le signe déjà), jamais le
  montant. Le service ne lève pas : clé absente, panne, refus du modèle, réponse coupée ou
  texte hors des 120 caractères finissent tous sur le repli. Le nombre de régénérations est
  plafonné par brouillon, parce que chaque clic est un appel payant.
- **Envoi** (`CardMailer`, Mailer, Messenger) : immédiat ou programmé (voir D9). Un seul
  message, `SendCardEmail`, et un seul service qui envoie ; le handler est **idempotent**,
  une carte déjà `sent` n'est jamais renvoyée. Le lien de l'e-mail est construit hors requête
  HTTP, donc à partir de `DEFAULT_URI`.
- **E-mail** : il annonce, il ne dévoile pas — ni le message, ni le montant. Il porte la mention
  du montant fictif, sans quoi il ressemblerait à un hameçonnage.
- **PDF** (`CardPdfRenderer`, Dompdf) : modèle dédié en CSS simple (tables, largeurs fixes en
  millimètres) : Dompdf ne gère ni flex, ni grid, ni Tailwind moderne. Les polices de la charte
  sont embarquées depuis `assets/fonts/` (licence OFL). Une page, A5 paysage, jamais deux.
  Ce n'est **pas** la version accessible de la carte : Dompdf ne produit pas de document
  balisé, c'est la page `/carte/{code}` qui tient ce rôle.
- **Page publique** : carte fermée puis ouverte au clic ; avec `prefers-reduced-motion`, elle
  s'affiche directement ouverte.
- **Accueil** : une promesse, **un seul** bouton, la carte en démonstration (thème Classique,
  valeurs fictives) et trois arguments. Rien d'autre : la page doit se comprendre en trois
  secondes.
- **Pages d'erreur** : une silhouette commune au ton de la marque, une seule issue, et rien de
  la panne — ni classe, ni trace. La 404 parle des cartes introuvables, la page générique
  couvre tous les autres codes.
- **Pages de texte** : `/a-propos` dit ce qui est fictif, ce que le site enregistre et ce qui
  part vers l'IA ; `/accessibilite` porte la déclaration, tirée de l'audit, et nomme ce qui
  n'est pas conforme. Avec l'accueil, ce sont les seules pages indexables.
- **Pied de page** : sur toutes les pages. Trois blocs — la marque et sa promesse, « Le site »,
  « Le projet » — puis la mention « marque fictive · aucun paiement ». Sur `/carte/{code}`, il
  se réduit à la marque, à l'accessibilité et à la mention (D15).

## 4. Exigences non fonctionnelles
- **Accessibilité AA** : label visible sur chaque champ, focus visible, erreurs en texte et en
  icône (résumé en haut et message sous chaque champ), cibles tactiles de 44 px, stepper dans un
  `<ol>` avec `aria-current="step"`, rien d'invisible quand l'animation est coupée.
- **Mobile first** dès 320 px.
- **Sécurité** : le texte de l'IA est un contenu non fiable, toujours échappé dans Twig.
  Aucun secret dans le dépôt.
- **Langue** : interface et contenu en français ; code, classes et commits en anglais.

## 5. Décisions
| # | Sujet | Décision | État |
|---|---|---|---|
| D1 | Envoi programmé | Composant **Scheduler** qui envoie à intervalle régulier les cartes dont `sendAt` est passé, avec un statut `scheduled` en base. Plus robuste qu'un `DelayStamp` si le worker redémarre. | prise |
| D2 | Base de données | SQLite (`var/data_dev.db`), suffisante pour le projet | prise |
| D3 | CSS | Tailwind 3.4 en utilitaires, binaire autonome, sans Node | prise |
| D6 | URL du tunnel | Une URL par étape (`/creer/{etape}`) : bouton « Retour » du navigateur, fonctionnement sans JavaScript, tests simples | prise (étape 3) |
| D8 | Ouverture de la carte | Un **lien** vers `?ouverte=1`, et non un bouton JavaScript : la carte s'ouvre sans JS, le « Retour » du navigateur la referme, Turbo évite déjà le rechargement, et le message reste absent de la page fermée | prise (étape 4) |
| D7 | Fin du tunnel avant l'e-mail | La carte est enregistrée (`draft` ou `scheduled`) et une confirmation minimale s'affiche ; l'étape 5 y branchera l'envoi | prise (étape 3) |
| D10 | Le PDF à la dernière étape | « Télécharger le PDF » est un **second bouton de soumission** de S4, pas un lien : la carte n'a pas encore de code. Il l'enregistre et mène à la confirmation, d'où le PDF se télécharge. Avec « Maintenant », il remplace l'envoi et la carte reste `draft` — c'est le seul chemin qui produit ce statut. Avec « Programmer », la date saisie est conservée : on ne jette pas une intention exprimée. | prise (étape 6) |
| D9 | Envoi immédiat | Un envoi « maintenant » est un envoi **programmé à l'instant même** : la carte passe `scheduled` avec `sendAt = maintenant`, et le message part en file dans la foulée. Un seul chemin d'envoi, la base porte l'intention, et le balayage du Scheduler rattrape un message perdu ou un worker arrêté. `draft` garde son sens : enregistrée, aucun envoi demandé. | prise (étape 5) |
| D11 | Métadonnées et indexation | `base.html.twig` porte `canonical` et Open Graph pour tout le site. L'image de partage est un PNG statique fabriqué depuis un SVG du styleguide, jamais une carte réelle. Le tunnel, la confirmation, la page d'une carte et les pages d'erreur sont en `noindex` ; `robots.txt` ferme `/carte/`, `/creer/` et `/_styleguide`. Un lien de carte collé dans une messagerie n'affiche ni message, ni montant, ni prénom. | prise (étape 7) |
| D12 | Appel HTTP direct | `MessageGenerator` parle à l'API avec **HttpClient** et non avec le SDK officiel : une dépendance de moins, une vingtaine de lignes pour une requête sans outils ni streaming, et `MockHttpClient` donne des tests déterministes. À reconsidérer le jour où il faudrait des outils, du streaming ou de la reprise. | prise (étape 8) |
| D13 | Un seul point de génération | Le message est écrit **à l'arrivée sur `/creer/apercu`**, puis enregistré dans le brouillon : recharger la page ne rappelle rien. « Régénérer » n'appelle pas l'API, il efface le message et redirige (303) ; c'est la règle d'arrivée qui rejoue. Génération synchrone, sans file ni JavaScript : le tunnel doit marcher sans JavaScript (D6). | prise (étape 8) |
| D14 | Ce que voit l'utilisateur quand l'IA ne répond pas | Le repli remplit **toujours** le champ : personne ne se retrouve devant une carte vide, contrairement au wireframe « erreur de l'IA ». Quand l'API a été appelée et a échoué, une alerte le dit et propose « Réessayer » et « Écrire mon message ». Quand il n'y a pas de clé, il n'y a pas d'échec à annoncer : le repli s'écrit en silence. | prise (étape 8) |
| D15 | Pied de page étendu | Le wireframe dessine un pied de page d'une ligne. Le site a depuis gagné un audit d'accessibilité, des pages d'erreur, un PDF, un dépôt public : il lui faut un pied de page qui les atteigne, et l'accessibilité doit se voir depuis **toutes** les pages. **Écart assumé au wireframe.** Pas de « mentions légales » : inventer un éditeur et un hébergeur pour une marque qui n'existe pas serait fabriquer des informations qui ont l'air vraies — `/a-propos` dit la même chose honnêtement. Le mode réduit de `/carte/{code}` est une réduction de contenu, pas une variante visuelle : un booléen, pas un enum. | prise (étape 10) |
| D4 | Abus du formulaire public | limiteur de débit, champ piège, plafond quotidien, ou liste d'adresses autorisées pour la démo. Le plafond de régénérations posé à l'étape 8 tient d'ici là, mais ne la remplace pas. | **ouverte**, avant l'étape 12 |
| D5 | Hébergement | mutualisé avec PHP et cron, ou conteneurs | **ouverte**, étape 12 |

## 6. Points d'attention signalés
- **E-mail** : les clients mail ne lisent ni SVG ni animation, d'où un PNG statique par thème
  (sans le message) et un HTML en tables avec styles en ligne.
- **Couleur `or`** : décorative seulement (2,69:1). Le texte doré sur fond clair utilise `or-fonce`.
- **Animations SVG** : le tracé doit rester visible au repos et sans animation.
