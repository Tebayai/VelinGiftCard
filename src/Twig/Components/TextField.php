<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Twig\FieldDescription;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Champ de saisie sur une ligne, avec libellé visible, aide et erreur.
 *
 * <twig:TextField name="recipientEmail" label="E-mail du destinataire" type="email" />
 * <twig:TextField name="senderName" label="Votre prénom" help="Il signera la carte." />
 * <twig:TextField name="recipientFirstName" label="Prénom" error="Indiquez le prénom." />
 *
 * Le libellé est toujours visible (jamais de placeholder en guise de libellé)
 * et la hauteur de 48 px dépasse la cible tactile de 44 px.
 */
#[AsTwigComponent]
final class TextField
{
    use FieldDescription;

    /** text, email, number, date, time, tel, url. */
    public string $type = 'text';

    public ?string $value = null;

    public ?string $placeholder = null;

    public ?string $autocomplete = null;

    /** Bornes pour type="number" ou type="date". */
    public int|string|null $min = null;
    public int|string|null $max = null;

    public function inputClasses(): string
    {
        $base = 'mt-2 h-12 w-full rounded-champ border bg-white px-4 text-base '
            .'transition-colors duration-300 ease-velin focus:outline-none focus:ring-2';

        // Bordure doublée en plus de la couleur : l'erreur reste perceptible
        // sans distinction de couleur (WCAG 1.4.1).
        return $this->hasError()
            ? $base.' border-2 border-erreur focus:ring-erreur'
            : $base.' border-bordure focus:border-bordeaux focus:ring-bordeaux';
    }
}
