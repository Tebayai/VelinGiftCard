<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Pied de page : la marque sur bordeaux profond, et la mention « marque fictive ».
 *
 * La mention est obligatoire sur toutes les pages : Vélin n'existe pas et
 * aucun paiement n'a lieu, cela doit rester lisible partout.
 */
#[AsTwigComponent]
final class Footer
{
    public string $mention = 'Marque fictive · projet de portfolio';
}
