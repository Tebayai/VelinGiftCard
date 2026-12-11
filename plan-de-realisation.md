# Plan de réalisation : Vélin

Estimations en jours de travail effectif (environ 6 h), marge de 25 % incluse, pour un profil en formation.
Total : environ 26 jours, soit 5 à 6 semaines à temps plein ou 10 à 12 semaines à mi-temps.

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
| 5 | Message par IA | Générer, régénérer et éditer le message | Service `MessageGenerator`, prompt (120 caractères maximum), délais d'attente, message de repli, état de chargement et d'erreur, tests avec un faux client HTTP | 2 j |
| 6 | E-mail et envoi programmé | Envoyer maintenant ou à une date | `CardMailer`, modèle d'e-mail en tables, 3 PNG par thème, envoi via Messenger, programmation (voir décision ci-dessous), statuts, page de confirmation | 3 j |
| 7 | PDF | Télécharger une version statique | `CardPdfRenderer` (Dompdf), modèle A5 paysage en CSS simple, route `/carte/{code}/pdf` | 1,5 j |
| 8 | Accueil et finitions | Compléter le parcours | Page d'accueil, balises meta, favicon, textes d'erreur, page de confirmation finale | 1,5 j |
| 9 | Accessibilité et responsive | Tenir le niveau AA | Audit clavier, lecteur d'écran (NVDA ou VoiceOver), test à 320 px, vérification du mouvement réduit, Lighthouse, correctifs | 2 j |
| 10 | Tests et qualité | Un code défendable en entretien | Tests PHPUnit (entité, services, tunnel), PHPStan, PHP CS Fixer | 2 j |
| 11 | Déploiement | Une démo en ligne | Hébergement, variables d'environnement, migrations, HTTPS, worker Messenger ou cron, e-mail de production | 1,5 j |
| 12 | Portfolio | Raconter le projet | README final, captures, GIF de démonstration, étude de cas (démarche, choix, difficultés) | 1,5 j |

## Jalons
- **J1, fin de l'étape 4** : parcours complet sans IA ni e-mail, avec la carte animée.
- **J2, fin de l'étape 5** : message généré par l'IA.
- **J3, fin de l'étape 7** : envoi, programmation et PDF.
- **J4, fin de l'étape 11** : démo en ligne.

## Décisions à prendre
1. **Envoi programmé** : Messenger avec `DelayStamp` est le plus simple (le message attend dans la file jusqu'à sa date), mais il dépend d'un worker qui tourne en continu. Le composant Scheduler lance à intervalle régulier une commande qui envoie les cartes dont `sendAt` est passé : plus robuste si le worker redémarre, et il montre une compétence de plus. **Recommandation : Scheduler, avec un statut `scheduled` en base.**
2. **Abus** : un formulaire public qui envoie des e-mails et appelle une API payante peut être détourné. À prévoir : limiteur de débit (`rate-limiter`), champ piège (honeypot), plafond d'e-mails par jour. Pour la démo en ligne, une option est de n'envoyer qu'à des adresses autorisées.
3. **Hébergement** : un hébergeur mutualisé avec PHP et cron suffit (le Scheduler peut s'appuyer sur un cron), une plateforme à conteneurs est plus souple mais plus longue à configurer.

## Risques
- **Animations SVG** : le tracé doit rester visible au repos et sans animation. À tester dès l'étape 4.
- **PDF** : Dompdf est limité en CSS. Prévoir 0,5 j de marge.
- **API d'IA** : latence et indisponibilité. Le message de repli et le bouton « Écrire mon message » sont obligatoires.
- **Scope** : toute idée nouvelle (paiement, comptes, nouveaux thèmes) passe après J4.
