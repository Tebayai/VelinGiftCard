# Intention : Vélin, cartes cadeaux de luxe

**Auteur** : Tebayai · **Statut** : validée · **Étape suivante** : [`../02-design/spec.md`](../02-design/spec.md)

## Problème
Un projet de portfolio de la formation CDA (Concepteur Développeur d'Applications) doit montrer,
sur un sujet compact, qu'on sait concevoir et livrer une application web complète : parcours
utilisateur, données, envoi d'e-mails, tâches programmées, appel à une API d'IA, génération de PDF,
et surtout un rendu visuel très soigné et accessible.

## Résultat attendu
Vélin, une marque fictive de cartes cadeaux de luxe. En quatre étapes, on compose une carte :
1. un **thème** (Classique, Noël, Anniversaire) ;
2. un **montant** (fictif) ;
3. un **destinataire** et un **ton** pour le message ;
4. un **aperçu animé**, avec un message proposé par l'IA puis modifiable.

La carte part par **e-mail**, tout de suite ou à une date choisie, ou se télécharge en **PDF**.
Le destinataire reçoit un lien vers une page où la carte s'ouvre avec une animation.

Une démo en ligne, un README et une étude de cas servent de support en entretien.

## Utilisateurs et systèmes concernés
- **L'expéditeur** : compose la carte, sans compte ni paiement.
- **Le destinataire** : reçoit l'e-mail et ouvre la page publique de la carte.
- **Le jury et les recruteurs** : lisent le code, la démo et l'étude de cas.
- **Systèmes** : un serveur SMTP (Mailpit en local), une API d'IA pour le message, une file
  Messenger et le Scheduler pour l'envoi programmé.

## Contraintes
- Montant fictif : aucun paiement, aucun compte utilisateur.
- Priorité au rendu visuel ; le back reste simple (Symfony, SQLite).
- Accessibilité AA, mobile first dès 320 px.
- L'application reste utilisable si l'API d'IA échoue ou n'a pas de clé.
- Un profil en formation : environ 26 jours de travail effectif.

## Hors périmètre
Paiement, comptes, nouveaux thèmes : rien de cela avant la fin de l'étape 4 du plan (jalon J1),
et seulement si le reste est livré.

## Questions ouvertes
- **Abus** : un formulaire public qui envoie des e-mails et appelle une API payante peut être
  détourné. Limiteur de débit, champ piège, plafond quotidien, ou envoi limité à des adresses
  autorisées pour la démo ? À trancher avant l'étape 12 (déploiement).
- **Hébergement** : mutualisé avec PHP et cron, ou plateforme à conteneurs ? À trancher à l'étape 12.
