<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendCardEmail;
use App\Message\SendDueCards;
use App\Repository\GiftCardRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Horloge de l'envoi programmé : à chaque battement, les cartes dues partent en file.
 *
 * Ce handler n'envoie rien lui-même. Il traduit « l'heure est passée » en autant de
 * messages `SendCardEmail`, qui sont la seule porte d'envoi : un e-mail qui échoue est
 * réessayé pour sa carte seule, sans bloquer les autres.
 */
#[AsMessageHandler]
final readonly class SendDueCardsHandler
{
    public function __construct(
        private GiftCardRepository $cards,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SendDueCards $message): void
    {
        foreach ($this->cards->findDueForSending(new \DateTimeImmutable()) as $card) {
            $this->bus->dispatch(new SendCardEmail($card->getCode()));
        }
    }
}
