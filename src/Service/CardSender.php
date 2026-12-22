<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use App\Message\SendCardEmail;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Demande l'envoi immédiat d'une carte, à la sortie du tunnel.
 *
 * Un envoi immédiat est un envoi programmé à l'instant même (décision D9) : la base
 * porte l'intention, et le Scheduler rattraperait la carte même si le message se
 * perdait. Le dispatch qui suit n'est là que pour qu'elle parte en quelques secondes
 * plutôt qu'au prochain battement.
 *
 * `scheduleFor()` est appelé après la validation du formulaire : la contrainte
 * « la date d'envoi doit être dans le futur » vise la saisie de l'utilisateur
 * (groupe STEP_MESSAGE) et ne s'exécute pas ici.
 */
final readonly class CardSender
{
    public function __construct(
        private MessageBusInterface $bus,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function sendNow(GiftCard $card): void
    {
        $card->scheduleFor(new \DateTimeImmutable());
        $this->entityManager->flush();

        $this->bus->dispatch(new SendCardEmail($card->getCode()));
    }
}
