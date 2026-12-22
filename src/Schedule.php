<?php

declare(strict_types=1);

namespace App;

use App\Message\SendDueCards;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * L'horloge de l'application : une seule tâche, le balayage des cartes à envoyer.
 *
 * La minute est la granularité de la saisie (champ `time`, heure de Paris) : inutile
 * de regarder plus souvent, et un décalage d'une minute ne se remarque pas sur une
 * carte programmée des semaines à l'avance.
 *
 * Consommée par `messenger:consume scheduler_default`.
 */
#[AsSchedule]
class Schedule implements ScheduleProviderInterface
{
    public function __construct(
        private CacheInterface $cache,
    ) {
    }

    public function getSchedule(): SymfonySchedule
    {
        return (new SymfonySchedule())
            ->stateful($this->cache) // ensure missed tasks are executed
            ->processOnlyLastMissedRun(true) // ensure only last missed task is run

            // Les cartes dues sont relues en base à chaque passage : un battement
            // manqué pendant un redémarrage ne perd rien, il décale seulement l'envoi.
            ->add(RecurringMessage::every('1 minute', new SendDueCards()))
        ;
    }
}
