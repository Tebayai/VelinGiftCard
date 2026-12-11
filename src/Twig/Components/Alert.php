<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\AlertVariant;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Message d'alerte en haut d'une étape : récapitulatif d'erreurs, panne de service.
 *
 * <twig:Alert title="2 champs à corriger">
 *     Le prénom et l'adresse e-mail du destinataire sont à vérifier.
 * </twig:Alert>
 *
 * `role="alert"` : le message est annoncé dès son apparition, y compris
 * lorsqu'il est injecté après le chargement de la page.
 */
#[AsTwigComponent]
final class Alert
{
    public AlertVariant $variant = AlertVariant::Error;

    public string $title = '';

    /** Texte secondaire. Ignoré si un contenu est passé entre les balises. */
    public ?string $message = null;

    /**
     * Accepte la valeur courte (`variant="…"`) aussi bien que l'énumération.
     * PropertyAccess ne convertit pas les chaînes en enum : sans ce mount,
     * seule la forme `:variant="…"` fonctionnerait. Une valeur inconnue
     * lève une erreur immédiate, ce qui est tout l'intérêt du typage.
     */
    public function mount(string|AlertVariant|null $variant = null): void
    {
        if (null !== $variant) {
            $this->variant = $variant instanceof AlertVariant ? $variant : AlertVariant::from($variant);
        }
    }

    public function classes(): string
    {
        $base = 'flex gap-3 rounded-carte border bg-beige-50 p-4';

        return $base.' '.match ($this->variant) {
            AlertVariant::Error => 'border-erreur text-erreur',
            AlertVariant::Success => 'border-succes text-succes',
        };
    }
}
