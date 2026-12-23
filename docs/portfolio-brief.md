# Vélin sur le portfolio : quoi dire, quoi montrer

Deux parties : **un texte à coller** dans un assistant quand tu travailleras sur ton
portfolio, et **la liste des captures** à faire toi-même avant.

Fais les captures d'abord : le texte y renvoie.

---

# Partie 1 — Les captures

## Préparer la machine

```bash
cd ~/Documents/GitHub/projets/VelinGiftCard
symfony console doctrine:fixtures:load -n     # remet la base de démo à zéro
symfony console tailwind:build --minify
symfony serve -d                               # http://127.0.0.1:8000
mailpit                                        # http://localhost:8025, pour l'e-mail
```

Pour voir une carte partir pour de bon, laisse tourner dans un second terminal :

```bash
symfony console messenger:consume scheduler_default async -vv
```

La carte `9QZD4MXCB7NP` est programmée **dix minutes après le chargement des fixtures** :
recharge-les, attends, et tu la verras passer toute seule. C'est le GIF le plus parlant du
projet après l'ouverture de la carte.

## Les onze captures, par ordre d'importance

Les trois premières suffisent si tu manques de temps. La 1 et la 4 sont celles qu'on regarde.

| # | Quoi | Où | Pourquoi celle-là |
|---|---|---|---|
| 1 | **La carte qui s'ouvre** — en GIF | `/carte/K7M2QX9TPA4B` puis `?ouverte=1` | Le cœur visuel. Tracé SVG animé, 700 ms. C'est ce qui fait cliquer. |
| 2 | Accueil | `/` | Pose la marque en une image. |
| 3 | Étape 1, le choix du thème | `/creer/theme` | Les trois motifs côte à côte. |
| 4 | Étape 4, l'aperçu en direct — en GIF | `/creer/apercu` | Tape dans le champ message : la carte de droite se met à jour en direct. Montre le Stimulus. |
| 5 | L'e-mail reçu | Mailpit, après un envoi | Tables, styles en ligne, motif en PNG attaché. Le travail invisible. |
| 6 | Le PDF | `/carte/K7M2QX9TPA4B/pdf` | A5 paysage, polices embarquées, une seule page. |
| 7 | Le styleguide | `/_styleguide` | Prouve que les composants sont un système, pas du copier-coller. |
| 8 | La page 404 | `/carte/XXXXXXXXXXXX` | Montre que le soin va jusqu'aux bords. |
| 9 | `/accessibilite` | `/accessibilite` | La déclaration qui nomme ses propres manques. Rare, et remarqué. |
| 10 | Mobile à 320 px | `/creer/apercu` | Même parcours, écran minimal. |
| 11 | La suite de tests | Terminal, `symfony composer qualite` | 243 tests, PHPStan niveau max. La capture la moins jolie et la plus convaincante en entretien. |

## Comment les prendre

- **Largeur desktop : 1280 px.** Fenêtre propre, pas d'onglets personnels, pas de barre de
  favoris, pas de notification.
- **Mobile : 320 px**, via les outils de développement (`Cmd+Option+I`, mode appareil,
  largeur 320). C'est la largeur minimale que le projet tient, autant le montrer.
- **Les GIF** : QuickTime enregistre l'écran (`Cmd+Maj+5`), puis convertis. Vise **moins de
  5 secondes** et **moins de 3 Mo**, sinon personne n'attend le chargement.
- **Masque Mailpit** : la capture 5 doit montrer l'e-mail, pas l'interface de Mailpit autour.
  Cadre serré sur le message.
- Range-les dans `docs/portfolio/captures/`, nommées `01-carte-ouverture.gif`,
  `02-accueil.png`, etc. Numérotées, elles restent dans l'ordre partout.

---

# Partie 2 — Le texte à coller

Copie tout ce qui suit dans ton assistant, quand tu seras sur le code de ton portfolio.
Remplace les deux `<...>` avant d'envoyer.

---

Je veux ajouter un projet à mon portfolio. Voici la matière ; aide-moi à écrire la page et à
l'intégrer à mon site.

**Mon portfolio** : `<dis ici la techno de ton portfolio, et où vivent les projets : un
dossier de Markdown, un composant React, un CMS…>`

**Le format attendu** : `<une page dédiée ? une carte dans une grille ? les deux ?>`

## Le projet

**Vélin** — une marque fictive de cartes cadeaux de luxe. Projet de formation CDA, mené seul,
en treize étapes dont onze sont faites.

On choisit un thème, un montant, un destinataire et un ton. Un modèle de langage écrit la
dédicace. La carte s'anime à l'ouverture, puis part par e-mail — tout de suite ou à une date
choisie — ou se télécharge en PDF. Le montant est fictif : ni paiement, ni compte.

**Ce que je voulais démontrer** : qu'une application Symfony peut être soignée visuellement
sans sacrifier l'accessibilité, les tests ni la lisibilité du code.

## La technique

Symfony 7.4 LTS, PHP 8.3, Twig, Doctrine ORM, SQLite. Tailwind 3.4 via `tailwind-bundle`,
donc **sans Node** dans le projet. AssetMapper et Stimulus, pas de bundler. Messenger sur
transport Doctrine et Scheduler pour l'envoi différé. Dompdf pour le PDF. HttpClient pour
l'appel au modèle.

Les composants d'interface sont des `symfony/ux-twig-component` : une classe PHP typée, un
gabarit Twig, les variantes en enums. Un catalogue vivant les répertorie, fermé en production.

## Les quatre choses dont je suis content, à mettre en avant

**1. La qualité est mesurée, pas affirmée.**
243 tests, 1874 assertions. PHPStan au **niveau max**, sans fichier de baseline — une baseline
range la dette dans un tiroir et annonce « zéro erreur » en mentant. Le projet compte deux
exceptions en tout, chacune justifiée sur sa ligne. Une seule commande, `composer qualite`,
enchaîne style, analyse statique, lint et tests.

L'analyse statique a trouvé deux vrais défauts qu'aucun test ne pouvait voir : un appel de
méthode sans garde-fou de type sur un chemin que l'interface ne produit jamais, et un bras de
`match` devenu injoignable. Le genre de bogue qui dort des années.

**2. Une décision d'architecture a payé six étapes plus tard.**
J'ai décidé tôt que « envoyer maintenant » ne serait pas un chemin à part, mais un envoi
**programmé à l'instant même** : la base porte l'intention, un balayage régulier ramasse les
cartes dues, et le handler est idempotent. Au moment de choisir un hébergement gratuit, j'ai
découvert qu'il interdisait les processus permanents — donc pas de worker. Ça n'a rien cassé :
une tâche planifiée d'une minute remplace le worker, parce que le dessin n'exigeait pas qu'il
soit permanent, seulement qu'il passe souvent.

**3. Le site refuse de mentir, et ça se voit dans le code.**
Pas de page « mentions légales » : inventer un éditeur et un hébergeur pour une marque qui
n'existe pas, ce serait fabriquer des informations qui ont l'air vraies. La déclaration
d'accessibilité dit « partiellement conforme » et **nomme ses manques** : le PDF n'est pas
balisé, aucun lecteur d'écran n'a testé le site. Et pour la démo en ligne, la page de
confirmation ne prétendra pas qu'un e-mail a été reçu quand il n'en part aucun.

**4. J'ai refusé d'envoyer de vrais e-mails depuis la démo.**
Un site public, sans compte, qui envoie à n'importe quelle adresse saisie par un inconnu, avec
un contenu que cet inconnu influence : c'est le dessin d'un outil de harcèlement au nom d'une
marque de luxe. Le problème n'était pas le budget — des services gratuits existent — mais
l'absence de compte et de limite d'envoi. La chaîne tourne quand même de bout en bout ; seule
la remise finale ne fait rien.

## La méthode de travail

Un cycle documenté, une étape à la fois, chaque étape avec son plan écrit **et validé avant
d'écrire la moindre ligne**. Le plan dit ce qu'on va faire, ce qu'on a écarté et pourquoi, et
ce qui prouvera que c'est fait. À la fin, le même document consigne les écarts entre le plan
et la réalité — ils sont instructifs.

Le projet a été mené avec un assistant de code, selon ces règles. Je peux en parler sans
gêne : je décidais, il exécutait, et les plans écrits sont la trace de qui décidait quoi.

## Ce que je ne prétends pas

À dire aussi, c'est ce qui rend le reste crédible :

- Aucun **lecteur d'écran** n'a testé le site. Un audit automatisé et une relecture manuelle,
  oui ; une personne avec NVDA ou VoiceOver, non.
- Le projet n'a **jamais appelé l'API du modèle pour de vrai** : chaque appel est payant, et
  le code tourne sur son message de repli. Le chemin d'appel se lit dans le dépôt, il n'a pas
  été exercé en conditions réelles.
- Le site **n'est pas encore en ligne**. Le plan de déploiement est écrit, l'hébergeur choisi
  et vérifié ; le déploiement reste à faire.

## Ce que j'attends de toi

1. Écris la page du projet pour mon portfolio, dans le ton de mon site. Mets le visuel et
   l'histoire devant, la liste de technologies derrière : un recruteur lit trois lignes avant
   de décider s'il continue.
2. Propose un titre et une accroche d'une phrase.
3. Dis-moi où placer les captures `<nombre>` que j'ai prises, et quelle légende donner à
   chacune.
4. Donne-moi une version courte — trois à quatre lignes — pour la carte du projet dans la
   grille d'accueil.
5. Si quelque chose, dans ce que je t'ai donné, sonne prétentieux ou invérifiable, dis-le et
   propose une formulation plus sobre.

---

# Partie 3 — Trois pièges

**Ne dis pas « site e-commerce ».** Il n'y a ni paiement ni panier, et un recruteur qui ouvre
la démo verra le décalage en dix secondes. Dis « parcours de création guidé ».

**Ne laisse pas le GIF peser 15 Mo.** C'est la première chose qui charge, et sur mobile elle
décidera si la page est lue. Moins de 3 Mo.

**Le dépôt est public : il sera lu.** `README.md` et `docs/` sont écrits pour ça — le README
mène au reste. Si quelqu'un ouvre `docs/03-build/`, il verra les plans d'étape et leurs
sections « Écarts au plan ». C'est un atout : peu de projets de portfolio montrent où le plan
s'est trompé.
