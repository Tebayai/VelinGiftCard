# Maintenance : Vélin

**Statut** : à venir, après la mise en ligne (étape 12 du plan).

## Fermer la boucle
Tout problème constaté sur la démo, et toute idée nouvelle, repart au début du cycle :
une nouvelle intention dans [`../01-plan/`](../01-plan/), sous la forme `AAAA-MM-JJ-sujet.md`
(problème, résultat attendu, contraintes, questions ouvertes). Pas de correctif « à la volée »
sans trace.

## Ce qu'il faudra surveiller
| Signal | Pourquoi | Réaction |
|---|---|---|
| Cartes `scheduled` dont `sendAt` est dépassé | le worker du Scheduler est arrêté | relancer le worker, puis écrire une intention si ça se répète |
| Erreurs du Mailer dans les logs | SMTP de production en panne ou quota atteint | vérifier la configuration, prévenir les expéditeurs si besoin |
| Taux de messages de repli de l'IA | API indisponible, clé expirée ou quota | vérifier la clé ; le parcours reste utilisable |
| Volume d'envois inhabituel | détournement du formulaire public (décision D4) | renforcer les limites |

Les seuils et l'outillage (logs, alertes) seront fixés avec l'hébergement.
