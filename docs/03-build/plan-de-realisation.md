# Plan de réalisation : Vélin

**Lit** : [`../02-design/spec.md`](../02-design/spec.md) · **Plans détaillés** : un fichier
`etape-NN-sujet.md` par étape, écrit en mode plan depuis [`modele-plan-etape.md`](modele-plan-etape.md)
et validé avant toute ligne de code.

Estimations en jours de travail effectif (environ 6 h), marge de 25 % incluse, pour un profil en formation.
Total : environ 28 jours, soit 6 semaines à temps plein ou 12 semaines à mi-temps.

## Principe : une tranche verticale d'abord
On construit tôt un parcours complet mais simple (thème, montant, destinataire, carte, page publique), puis on ajoute l'IA, l'e-mail et le PDF. À chaque jalon, l'application fonctionne et se montre.

## Les étapes

| # | Étape | Objectif | Livrables | Durée |
|---|---|---|---|---|
| 0 | Mise en place | Un projet qui démarre, avec la charte intégrée | Dépôt Git, projet Symfony, bundle Tailwind, tokens, polices, `CLAUDE.md` et `README.md` à la racine, Mailpit | 1 j |
| 1 | Fondations UI | Les briques visuelles réutilisables | `base.html.twig`, composants Twig (Button, TextField, Textarea, Alert, Loader, pastilles radio), page interne de styleguide | 2 j |
| 2 | Données et CRUD | Stocker une carte avec un code non devinable | Entité `GiftCard`, enums (thème, ton, statut), migration, code unique de 12 caractères, validations, fixtures | 1,5 j |
| 3 | Tunnel de création | Les 4 étapes jusqu'à l'aperçu | Stepper vertical et horizontal (Stimulus), un formulaire par étape conservé en session, aperçu en direct sur desktop, modification d'une étape déjà validée, scroll automatique sur l'étape active | 4 j |
| 4 | Carte animée | Le cœur visuel du projet | Composant `GiftCard`, 3 motifs SVG, animation de tracé, `prefers-reduced-motion`, page `/carte/{code}` avec ouverture, 404 | 3 j |
| 5 | E-mail et envoi programmé | Envoyer maintenant ou à une date | `CardMailer`, modèle d'e-mail en tables, 3 PNG par thème, envoi via Messenger, programmation (voir décision ci-dessous), statuts, page de confirmation | 3 j |
| 6 | PDF | Télécharger une version statique | `CardPdfRenderer` (Dompdf), modèle A5 paysage en CSS simple, route `/carte/{code}/pdf` | 1,5 j |
| 7 | Accueil et finitions | Compléter le parcours | Page d'accueil, balises meta, favicon, textes d'erreur, page de confirmation finale | 1,5 j |
| 8 | Message écrit par l'IA | Le texte que personne n'a envie d'écrire | `MessageGenerator` (HttpClient), clé en `.env.local`, états de S4 (chargement, erreur, « Régénérer »), repli sur `FallbackMessage` | 2 j |
| 9 | Accessibilité et responsive | Tenir le niveau AA | Audit clavier, lecteur d'écran (NVDA ou VoiceOver), test à 320 px, vérification du mouvement réduit, Lighthouse, correctifs | 2 j |
| 10 | Pied de page et densité | Un site qui ne sonne pas vide | Pied de page en trois blocs, pages `/a-propos` et `/accessibilite`, correction des vides sur grand écran | 1,5 j |
| 11 | Tests et qualité | Un code défendable en entretien | **Fait.** PHPStan niveau max sans baseline, PHP CS Fixer, `composer qualite`, tests de `CardCreator`, `CardSender`, `FormErrorExtension` et des cinq derniers composants ; mise à jour de sécurité Symfony 7.4.27 | 2 j |
| 12 | Déploiement | Une démo en ligne | Hébergement, variables d'environnement, migrations, HTTPS, worker Messenger ou cron, e-mail de production | 1,5 j |
| 13 | Portfolio | Raconter le projet | README final, captures, GIF de démonstration, étude de cas (démarche, choix, difficultés) | 1,5 j |

## Jalons
- **J1, fin de l'étape 4** : parcours complet sans IA ni e-mail, avec la carte animée.
- **J2, fin de l'étape 7** : envoi, programmation et PDF.
- **J3, fin de l'étape 12** : démo en ligne.

## Décisions
Les décisions (prises et ouvertes) sont tenues dans la spécification :
[`../02-design/spec.md`, section 5](../02-design/spec.md#5-décisions).

## Risques
- **Animations SVG** : le tracé doit rester visible au repos et sans animation. Levé à l'étape 4 :
  `motion-reduce:animate-none` sur chaque tracé, et le styleguide montre l'état au repos à côté
  de l'état animé pour que l'écart se voie.
- **PDF** : Dompdf est limité en CSS. Levé à l'étape 6, au prix de trois contournements
  consignés dans son plan (fond hors flux, largeurs en millimètres, hauteurs sur les cellules).
- **API d'IA** : latence et indisponibilité. Levé à l'étape 8 : le repli remplit toujours le
  champ, l'échec s'annonce, et l'attente est bornée. Reste à mesurer sur des appels réels la
  **longueur** des réponses, le jour où une clé est posée.
- **`MessageGenerator`** : tranché avant l'étape 7. Le message écrit par l'IA devient une
  **étape à part entière, la 8**, et les étapes suivantes sont décalées d'un rang — appel HTTP,
  clé d'API, texte non fiable et trois états de S4 pèsent plus que l'étape 7 entière.
  `FallbackMessage` tient le rôle d'ici là.
- **Scope** : toute idée nouvelle (paiement, comptes, nouveaux thèmes) passe après J4.

## Avancement
| # | Étape | État | Plan détaillé |
|---|---|---|---|
| 0 | Mise en place | faite | — |
| 1 | Fondations UI | faite (gabarit de base, 9 composants, styleguide interne) | — |
| 2 | Données | faite (entité `GiftCard`, enums, migration, `CodeGenerator`, repository, fixtures, tests) | — |
| 3 | Tunnel de création | faite | [`etape-03-tunnel.md`](etape-03-tunnel.md) |
| 4 | Carte animée | faite (`GiftCard`, `CardMotif`, `/carte/{code}`, 404) | [`etape-04-carte.md`](etape-04-carte.md) |
| 5 | E-mail et envoi programmé | faite (`CardMailer`, `SendCardEmail`, Scheduler, S5) | [`etape-05-email.md`](etape-05-email.md) |
| 6 | PDF | faite (`CardPdfRenderer`, `/carte/{code}/pdf`, polices embarquées) | [`etape-06-pdf.md`](etape-06-pdf.md) |
| 7 | Accueil et finitions | faite (accueil S0, métadonnées, favicons, `robots.txt`, page d'erreur générique) | [`etape-07-finitions.md`](etape-07-finitions.md) |
| 8 | Message écrit par l'IA | faite (`MessageGenerator`, repli, régénération plafonnée) | [`etape-08-ia.md`](etape-08-ia.md) |
| 9 | Accessibilité et responsive | faite (audit AA, 4 correctifs, `AccessibilityTest`) | [`etape-09-accessibilite.md`](etape-09-accessibilite.md) |
| 10 | Pied de page et densité | faite (pied de page, `/a-propos`, `/accessibilite`, colonne d'aperçu) | [`etape-10-pied-de-page.md`](etape-10-pied-de-page.md) |
| 11 à 13 | | à venir | |

Les étapes 0 à 2 ont été réalisées avant l'adoption de ce cycle : elles n'ont pas de plan
détaillé, leur trace est l'historique Git.
