<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use App\Enum\Tone;

/**
 * Message proposé quand l'IA ne peut pas en rédiger un : pas encore branchée, clé absente
 * ou API en panne. L'expéditeur peut toujours le modifier.
 *
 * Toujours valide : il tient dans les 120 caractères de la carte, même avec un prénom
 * long. Sinon l'utilisateur recevrait une erreur sur un texte qu'il n'a pas écrit.
 */
final class FallbackMessage
{
    public function for(Tone $tone, ?string $firstName): string
    {
        $firstName = trim((string) $firstName);

        if ('' !== $firstName) {
            $message = sprintf($this->withName($tone), $firstName);

            if (mb_strlen($message) <= GiftCard::MAX_MESSAGE_LENGTH) {
                return $message;
            }
        }

        return $this->withoutName($tone);
    }

    private function withName(Tone $tone): string
    {
        return match ($tone) {
            Tone::Chaleureux => 'Pour toi, %s, avec toute mon affection.',
            Tone::Complice => '%s, un petit rien qui te ressemble. À toi d\'en faire bon usage !',
            Tone::Solennel => '%s, recevez cette attention avec mes sentiments les plus sincères.',
        };
    }

    private function withoutName(Tone $tone): string
    {
        return match ($tone) {
            Tone::Chaleureux => 'Pour toi, avec toute mon affection.',
            Tone::Complice => 'Un petit rien qui te ressemble. À toi d\'en faire bon usage !',
            Tone::Solennel => 'Recevez cette attention avec mes sentiments les plus sincères.',
        };
    }
}
