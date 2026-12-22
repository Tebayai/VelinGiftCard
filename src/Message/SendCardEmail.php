<?php

declare(strict_types=1);

namespace App\Message;

/**
 * « Envoyer la carte {code} ».
 *
 * Le message ne transporte que le code : il peut attendre en file le temps que le
 * worker le reprenne, et c'est l'état de la carte en base qui fait foi au moment de
 * l'envoi, pas une copie figée au moment où le message a été posté.
 */
final readonly class SendCardEmail
{
    public function __construct(public string $code)
    {
    }
}
