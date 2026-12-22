<?php

declare(strict_types=1);

namespace App\Message;

/**
 * Battement du Scheduler : « regarde quelles cartes sont dues ».
 *
 * Sans donnée : l'heure qui compte est celle de la consommation, pas celle de
 * la planification. Un battement manqué pendant un redémarrage ne perd donc rien
 * (voir `App\Schedule` et la décision D1 de la spécification).
 */
final readonly class SendDueCards
{
}
