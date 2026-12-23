<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Groupe de boutons radio rendus en pastilles : montant, ton, mode d'envoi.
 *
 * <twig:RadioPills name="tone" legend="Ton du message" value="chaleureux"
 *                  :options="{ chaleureux: 'Chaleureux', complice: 'Complice' }" />
 *
 * <twig:RadioPills name="amount" legend="Montant" :columns="2" :large="true"
 *                  :options="{ 25: '25 €', 50: '50 €' }" />
 *
 * Ce sont de vrais <input type="radio"> masqués par `sr-only` : la navigation
 * au clavier (flèches), l'annonce du groupe et l'envoi du formulaire restent
 * ceux du navigateur. Seul l'habillage change, via la variante `peer-checked`.
 */
#[AsTwigComponent]
final class RadioPills
{
    public string $name = '';

    public string $legend = '';

    /**
     * Tableau valeur => libellé, dans l'ordre d'affichage.
     *
     * @var array<string|int, string>
     */
    public array $options = [];

    /** Valeur cochée. Comparée en souple : les clés de tableau PHP deviennent des entiers. */
    public string|int|null $value = null;

    /** Masque le titre du groupe à l'écran sans le retirer de l'arbre d'accessibilité. */
    public bool $legendHidden = false;

    /** 0 : pastilles à la suite, repliées si besoin. 2 ou plus : grille à n colonnes. */
    public int $columns = 0;

    /** Pastilles hautes en Cormorant, pour les montants. */
    public bool $large = false;

    /** Identifiant du groupe, cible des liens du résumé d'erreurs. Calculé depuis `name` s'il manque. */
    public ?string $id = null;

    /** Message d'erreur du groupe : texte et icône sous les pastilles, relié par `aria-describedby`. */
    public ?string $error = null;

    public function groupId(): string
    {
        return $this->id ?? 'f-'.preg_replace('/[^a-z0-9]+/i', '-', $this->name);
    }

    public function errorId(): string
    {
        return $this->groupId().'-erreur';
    }

    public function hasError(): bool
    {
        return null !== $this->error && '' !== $this->error;
    }

    public function layoutClasses(): string
    {
        return match ($this->columns) {
            0 => 'flex flex-wrap gap-3',
            2 => 'grid grid-cols-2 gap-3',
            3 => 'grid grid-cols-3 gap-3',
            default => 'grid grid-cols-4 gap-3',
        };
    }

    public function pillClasses(): string
    {
        $base = 'inline-flex min-h-[44px] items-center justify-center rounded-champ border border-bordure px-4 '
            .'text-sm transition-colors duration-300 ease-velin '
            .'peer-checked:border-bordeaux peer-checked:bg-bordeaux peer-checked:text-beige-50 '
            .'peer-focus-visible:ring-2 peer-focus-visible:ring-bordeaux '
            .'peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-beige-50';

        return $this->large ? $base.' h-12 w-full font-titre text-xl font-semibold' : $base;
    }

    public function isChecked(string|int $candidate): bool
    {
        return null !== $this->value && (string) $candidate === (string) $this->value;
    }
}
