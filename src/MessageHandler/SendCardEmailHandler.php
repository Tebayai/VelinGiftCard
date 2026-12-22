<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendCardEmail;
use App\Repository\GiftCardRepository;
use App\Service\CardMailer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Le seul endroit d'où part l'e-mail d'une carte, que l'envoi ait été demandé
 * tout de suite ou programmé.
 *
 * Idempotent : une carte déjà envoyée ressort sans second e-mail. Deux messages
 * peuvent viser la même carte — l'envoi immédiat et le balayage du Scheduler se
 * croisent — et une tentative de Messenger peut rejouer un message.
 */
#[AsMessageHandler]
final readonly class SendCardEmailHandler
{
    public function __construct(
        private GiftCardRepository $cards,
        private CardMailer $mailer,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SendCardEmail $message): void
    {
        $card = $this->cards->findOneByCode($message->code);

        if (null === $card) {
            // Carte supprimée entre-temps : il n'y a rien à envoyer et rien à réessayer.
            // On journalise le code, jamais l'adresse du destinataire.
            $this->logger->warning('Carte introuvable, envoi abandonné.', ['code' => $message->code]);

            return;
        }

        if ($card->isSent()) {
            $this->logger->info('Carte déjà envoyée, message ignoré.', ['code' => $message->code]);

            return;
        }

        $this->mailer->send($card);
    }
}
