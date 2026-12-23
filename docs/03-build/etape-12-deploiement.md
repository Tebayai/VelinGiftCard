# Étape 12 : déploiement

**Statut** : brouillon · **Lit** : [`spec.md`](../02-design/spec.md),
[`deploiement.md`](../05-deploy/deploiement.md), ligne 12 du
[plan de réalisation](plan-de-realisation.md), décision D9

## Objectif
Une démo en ligne, gratuite, déployée par git — et qui ne ment sur rien.

## La contrainte, posée d'abord

**Zéro euro, et aucun service payant, l'e-mail compris.** Cette contrainte n'est pas une gêne
à contourner : elle décide de l'hébergeur, du sort du worker et du sort de l'e-mail. Les trois
sections suivantes s'y plient, et l'une d'elles conclut qu'il ne faut pas envoyer d'e-mail du
tout — pour une raison qui n'a rien à voir avec l'argent.

Un rappel utile : un Symfony ne peut pas aller sur GitHub Pages, qui ne sert que des fichiers
statiques. Il faut un hébergeur qui exécute du PHP. « Déployer par git » voudra donc dire
« git pousse le code, un script le déploie », pas « git héberge le site ».

## A. L'hébergeur : alwaysdata, offre gratuite

Vérifié dans leur documentation le 23/12/2026 :

| Ce qu'il faut | Ce que l'offre gratuite donne |
|---|---|
| PHP 8.3 | Versions 8.0 à 8.6 disponibles — 8.3 y figure |
| Fichier SQLite qui survit | 1 Go de disque SSD, persistant (fichiers, bases et e-mails confondus) |
| Un battement chaque minute | Tâches planifiées, **intervalle minimal d'une minute** |
| Accès pour déployer | SSH « sur tous nos environnements », pas de root |
| Prix | 0 €/mois, « available for life », sans publicité |

Les limites, à connaître avant de s'engager :

- **« You can't run services »** sur l'offre gratuite. Pas de processus permanent, donc **pas
  de worker Messenger** qui tourne en continu. C'est le point dur ; la section B le traite.
- **« You can't use the Free plan for profit »** — un portfolio n'est pas lucratif.
- **Une seule adresse** : `<compte>.alwaysdata.net`. Pas de nom de domaine propre, ce qui en
  coûterait un.
- **256 Mo de RAM, ¼ de CPU.** Peu. Dompdf est le gourmand du projet.
- Le déploiement par git **n'est pas documenté** chez eux. SSH l'est : le déploiement se fera
  donc par `git pull` dans un script, pas par un dépôt distant chez l'hébergeur. *À vérifier à
  l'inscription : que `git` soit bien installé sur le serveur.*

### Pourquoi pas les autres

- **Render.** Éliminé par leur propre documentation : *« Paid services can preserve local
  filesystem changes by attaching a persistent disk, but Free web services cannot »*, et les
  bases SQLite locales y sont citées nommément comme perdues *« every time the service
  redeploys, restarts, or spins down »*. S'y ajoutent : ni worker ni cron gratuits, PHP absent
  des runtimes natifs (donc Docker), et une mise en veille au bout de 15 minutes avec une
  minute de réveil.
- **Fly.io.** 1 $ de crédit sans carte, puis 5 $ par mois **une fois une carte ajoutée**. Ce
  n'est pas gratuit sans carte.
- **Hébergements mutualisés gratuits** (InfinityFree, ByetHost). Ni SSH ni cron : le battement
  de la section B serait impossible.

## B. Le worker : l'architecture de l'étape 5 nous sauve

Sans service permanent, `messenger:consume scheduler_default async -vv` ne peut pas tourner.
Rien ne partirait.

Sauf que la **décision D9** a déjà résolu le problème, dix-neuf mois avant de le rencontrer.
« Maintenant » n'est pas un chemin à part : c'est un envoi **programmé à l'instant même**, la
base porte l'intention, et `SendDueCards` ramasse les cartes dues à chaque battement. Le
handler est idempotent. Rien, dans ce dessin, n'exige que le consommateur soit *permanent* :
il exige qu'il passe *souvent*.

Une tâche planifiée chaque minute suffit donc :

```bash
php bin/console messenger:consume scheduler_default async \
    --time-limit=55 --memory-limit=96M --no-interaction --env=prod
```

`--time-limit=55` fait sortir le processus avant le battement suivant : alwaysdata saute une
exécution si la précédente court encore, et deux consommateurs ne se marcheront pas dessus.
`--memory-limit=96M` tient dans les 256 Mo.

L'écart avec le développement est une latence : jusqu'à une minute au lieu de quelques
secondes. Pour une carte cadeau, c'est invisible.

## C. L'e-mail : la démo n'en envoie aucun

**Décision : `MAILER_DSN=null://null` en production.** Trois raisons, dans l'ordre de poids.

### 1. L'abus, et c'est la raison qui suffirait seule
Le site est public, sans compte, et envoie un e-mail à **n'importe quelle adresse qu'un
inconnu saisit**, avec un contenu qu'il influence : le nom de l'expéditeur est un champ libre,
et le détail libre nourrit le message écrit par l'IA. C'est, mot pour mot, le dessin d'un
outil de harcèlement ou d'hameçonnage — au nom d'une marque de luxe qui n'existe pas.

Un projet de portfolio ne peut pas ouvrir ça sur l'internet. Ce n'est pas une question de
budget : même avec un service payant, il ne faudrait pas le faire sans compte utilisateur ni
limite d'envoi, et ni l'un ni l'autre n'est au programme.

### 2. L'hébergeur ne le garantit pas
Le relais SMTP et la file SMTP d'alwaysdata sont *« available only in Private Cloud
environments »*. L'envoi direct depuis le Public Cloud n'est documenté nulle part : on ne
construit pas une démo sur une capacité non documentée.

### 3. Un SMTP tiers gratuit existe, mais ne règle que la raison 2
Plusieurs services offrent quelques centaines d'envois par jour sans carte. Ils lèveraient
l'obstacle technique et laisseraient entier le problème d'abus. Écartés pour cette seule
raison.

### Ce que la démo perd — presque rien
La chaîne entière continue de tourner : le message est mis en file, la tâche planifiée le
consomme, `CardMailer` **construit et rend l'e-mail pour de bon**, la carte passe à `sent`. Seul
le dernier geste, la remise, ne fait rien. Et la page de confirmation offre déjà « Voir la
carte » et « Télécharger le PDF » : le visiteur voit exactement ce que le destinataire aurait
reçu.

### Le levier, documenté mais non activé
Si l'envoi réel devenait souhaitable un jour, la bonne manière n'est pas de brancher un SMTP
tel quel, mais de poser d'abord le garde-fou de Symfony :

```yaml
framework:
    mailer:
        envelope:
            recipients: ['adresse-du-proprietaire@exemple.fr']
```

Tout e-mail part alors vers cette seule adresse, quel que soit son `To:`. Le parcours se
démontre de bout en bout, et aucun inconnu ne peut être atteint. À inscrire dans la
documentation ; à ne pas activer dans cette étape.

## D. Le site ne doit pas mentir

C'est le travail de code de l'étape, et il naît de la section C.

La page de confirmation écrit aujourd'hui « **Camille l'a reçue à 14:32** ». En production,
avec `null://null`, cette phrase serait **fausse** : la carte est marquée envoyée, et rien
n'est parti. Le projet a refusé d'inventer un éditeur et un hébergeur à l'étape 10 (décision
D15) ; il ne va pas inventer une remise d'e-mail à l'étape 12.

D'où un drapeau `DEMO_MODE`, lu depuis l'environnement :

- **La confirmation** dit ce qui s'est réellement passé : la carte est prête, l'e-mail n'a pas
  été envoyé, voici son lien. Les trois autres états (programmée, en partance, enregistrée)
  sont réécrits de la même façon.
- **Un bandeau discret**, une fois, en tête du tunnel : « Démonstration : aucun e-mail n'est
  envoyé, et le message est écrit par un modèle de repli. »
- **`/a-propos`** gagne une section « Ce que cette démo ne fait pas » : pas d'e-mail, pas
  d'appel à l'IA, base remise à zéro par les fixtures.

Le drapeau vaut `0` en développement et en test : aucun test existant ne change.

## E. Le message par l'IA : repli assumé

`AI_API_KEY` reste **vide** en production — chaque appel est payant. `MessageGenerator` bascule
alors sur `FallbackMessage`, ce qui est son comportement prévu depuis l'étape 8 et déjà couvert
par les tests. La page le dit déjà quand l'écriture échoue ; `/a-propos` le dira aussi.

C'est un vrai manque de la démo, à ne pas masquer : le texte proposé sera générique. Le code
de l'appel, lui, se lit dans le dépôt.

## F. L'intégration continue, elle, est vraiment gratuite

GitHub Actions est gratuit sur un dépôt public. Un workflow sur chaque poussée :

1. `composer install`
2. `composer qualite` — style, PHPStan niveau max, lint Twig, lint conteneur, 243 tests
3. **`composer audit`** — ajouté ici. L'étape 11 a découvert 63 avis de sécurité vieux d'une
   semaine parce qu'un outil a buté dessus par hasard. Ça ne doit pas dépendre du hasard.

Le déploiement reste **manuel**, déclenché à la main par le script de la section G. Automatiser
la mise en ligne sur chaque `push` demanderait de confier une clé SSH à GitHub, et la démo
n'est pas assez critique pour justifier ce dépôt de clé.

## Fichiers modifiés

| Fichier | Création ou modification | Pourquoi |
|---|---|---|
| `.github/workflows/qualite.yml` | création | CI : `composer qualite` + `composer audit` |
| `bin/deploy.sh` | création | Les sept gestes du déploiement, dans l'ordre, idempotents |
| `.env` | modification | `DEMO_MODE=0` par défaut |
| `config/packages/twig.yaml` | modification | `demo_mode` en variable globale |
| `templates/create/confirmation.html.twig` | modification | Ne pas annoncer une remise qui n'a pas lieu |
| `templates/base.html.twig` | modification | Le bandeau de démonstration |
| `templates/static/a-propos.html.twig` | modification | « Ce que cette démo ne fait pas » |
| `tests/Controller/DemoModeTest.php` | création | Les deux modes disent la vérité |
| `bin/purge-demo.sh` | création | Rechargement hebdomadaire des fixtures |
| `docs/05-deploy/deploiement.md` | modification | La procédure réelle, pas un plan d'intention |
| `README.md`, `CLAUDE.md` | modification | Adresse de la démo, ses limites |

Aucun fichier de `src/` ne change : le drapeau est une variable Twig, pas une branche de
logique métier.

## Ordre des travaux

1. **Le code d'abord, en local** : `DEMO_MODE`, les trois gabarits, le test. La suite passe.
2. **Créer le compte** alwaysdata, choisir PHP 8.3, vérifier que `git` et `composer` répondent
   en SSH. *Si l'un manque, s'arrêter là et le dire : le reste du plan en dépend.*
3. **Premier déploiement à la main**, geste par geste, en notant ce qui coince.
4. **Écrire `bin/deploy.sh`** à partir de ce qui a réellement marché, jamais l'inverse.
5. **Les deux tâches planifiées** : le battement d'une minute, puis la purge hebdomadaire.
   Vérifier qu'une carte programmée change de statut toute seule, et que la purge ne tourne
   pas pendant qu'on regarde la démo.
6. **Le workflow CI.**
7. **Relire la démo en ligne** comme un visiteur : parcours complet, carte, PDF, 404, les deux
   pages de texte, à 320 px et à 1280 px.
8. **Mettre à jour la documentation** avec l'adresse réelle.

## Risques

- **`git` ou `composer` absent du serveur.** Tout le plan de déploiement tombe. *Parade* :
  c'est l'étape 2, avant tout travail ; le repli est `rsync` depuis le poste.
- **256 Mo de RAM pour Dompdf.** Le PDF embarque quatre polices et un fond pleine page. Il
  peut dépasser. *Parade* : le mesurer tôt, sur la carte la plus chargée. Si ça casse, le PDF
  est la fonction qu'on dégrade, pas la carte.
- **Le disque d'1 Go compte aussi les bases et les e-mails.** `vendor/` pèse déjà quelques
  dizaines de Mo. *Parade* : `composer install --no-dev`, et surveiller après le premier
  déploiement.
- **La tâche d'une minute consomme du CPU en continu** sur un ¼ de CPU partagé, alors que la
  base est vide 99 % du temps. alwaysdata demande que « resource usage stay reasonable ».
  *Parade* : `--time-limit=55` borne chaque passage ; si c'est trop, passer à cinq minutes et
  l'écrire sur la page « à propos ».
- **La démo accumule les cartes des visiteurs.** Adresses e-mail réelles, saisies par des
  inconnus, dans un SQLite sur un hébergement gratuit. *Parade* : tâche hebdomadaire de
  rechargement des fixtures (question tranchée n° 1), annoncée sur `/a-propos` et sur la
  confirmation. **`doctrine:fixtures:load` vide la base** : la tâche doit tourner à une heure
  creuse, et la confirmation doit prévenir que le lien n'est pas éternel.
- **`APP_SECRET` posé en clair dans un fichier du serveur.** *Parade* : variable
  d'environnement d'alwaysdata, jamais un fichier versionné. `.env.dev` a été supprimé à
  l'étape 11 pour la même raison.

## Solutions écartées

- **Docker sur Render ou Fly.** Plus de maîtrise, mais Render perd le SQLite et Fly demande
  une carte. Écartées en A.
- **Passer à PostgreSQL** pour contourner la non-persistance de Render. Changerait le projet
  pour s'adapter à un hébergeur, alors qu'un autre hébergeur garde SQLite. Et les bases
  gratuites expirent souvent (30 jours chez Render). Écartée.
- **Déploiement automatique sur chaque `push`.** Écartée en F : une clé SSH confiée à GitHub
  pour une démo qui se redéploie une fois par mois.
- **Un SMTP tiers gratuit.** Écartée en C.3 : règle le problème technique, pas le problème
  d'abus.
- **Masquer le problème d'e-mail en laissant la confirmation telle quelle.** C'est l'option
  qui demandait le moins de travail, et la seule que le projet ne pouvait pas prendre.
  Écartée en D.

## Questions tranchées

1. **Purge hebdomadaire.** Une seconde tâche planifiée recharge les fixtures une fois par
   semaine. Les adresses laissées par les visiteurs ne s'accumulent pas, le disque reste
   maîtrisé, et la remise à zéro est annoncée sur `/a-propos` et sur la page de confirmation
   — une carte créée aujourd'hui ne survivra pas à la semaine, le visiteur doit le savoir
   avant de partager son lien.
2. **Le champ « adresse du destinataire » reste tel quel.** Le parcours démontré doit être
   celui du produit, pas une version amputée pour la démo. La contrepartie — on demande une
   adresse dont on ne se sert pas — est tenue par les deux mesures ci-dessus : la purge, et
   la mention explicite sur `/a-propos`.
3. **Pas de plafond de cartes.** La purge hebdomadaire protège déjà le disque ; un compteur
   ajouterait un état à tenir pour un risque que l'étape 11 a montré inexistant (1 Go de
   disque, une carte pèse quelques centaines d'octets).

## Preuve

Ce qui démontrera que l'étape est faite :

- L'adresse `https://<compte>.alwaysdata.net` répond, en HTTPS, sur un parcours complet.
- Une carte programmée dans deux minutes passe à `sent` **sans intervention** : la tâche
  planifiée fonctionne.
- `/carte/{code}` et `/carte/{code}/pdf` répondent en production.
- `/_styleguide` renvoie **404** en production (la route porte déjà
  `condition: "env('APP_ENV') !== 'prod'"` — à vérifier en ligne, pas sur parole).
- Aucune page n'affiche de trace d'exception ; la page d'erreur de marque s'affiche.
- La confirmation **ne prétend pas** qu'un e-mail a été reçu, et prévient que le lien ne
  survivra pas à la purge hebdomadaire.
- Le workflow CI est vert sur GitHub, `composer audit` compris.
- La suite locale passe toujours, avec le test des deux modes en plus.
- `bin/deploy.sh` rejoué une seconde fois ne casse rien.

## Écarts au plan

*(à remplir pendant la réalisation)*

## Vérifications passées

*(à remplir à la fin)*
