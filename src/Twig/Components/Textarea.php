<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Twig\FieldDescription;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Zone de saisie multiligne : détail libre pour l'IA, message de la carte.
 *
 * <twig:Textarea name="extraDetail" label="Un détail à mentionner ?"
 *                :required="false" help="Un souvenir, une anecdote." />
 */
#[AsTwigComponent]
final class Textarea
{
    use FieldDescription;

    public int $rows = 3;

    public ?string $value = null;

    public ?string $placeholder = null;

    public ?int $maxlength = null;

    public function inputClasses(): string
    {
        $base = 'mt-2 w-full rounded-champ border bg-white px-4 py-3 text-base '
            .'transition-colors duration-300 ease-velin focus:outline-none focus:ring-2';

        return $this->hasError()
            ? $base.' border-2 border-erreur focus:ring-erreur'
            : $base.' border-bordure focus:border-bordeaux focus:ring-bordeaux';
    }
}
