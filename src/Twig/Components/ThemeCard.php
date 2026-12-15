<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\Theme;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Choix d'un thème : une carte cliquable qui enveloppe un vrai bouton radio.
 *
 * <twig:ThemeCard theme="noel" name="theme_step[theme]" :checked="true" />
 *
 * Comme pour RadioPills, l'input est masqué par `sr-only` et l'habillage suit son état
 * par `peer-checked` : flèches du clavier et annonce du groupe restent celles du navigateur.
 * Plusieurs ThemeCard d'un même `name` se placent dans un <fieldset> avec sa <legend>.
 *
 * Le bandeau bordeaux accueillera le motif SVG du thème (étape 4 du plan) ; il est
 * décoratif, le nom et la description portent le sens.
 */
#[AsTwigComponent]
final class ThemeCard
{
    public Theme $theme = Theme::Classique;

    public string $name = '';

    public bool $checked = false;

    /** Accepte la forme courte (`theme="noel"`) ; une valeur inconnue lève une erreur. */
    public function mount(string|Theme|null $theme = null): void
    {
        if (null !== $theme) {
            $this->theme = $theme instanceof Theme ? $theme : Theme::from($theme);
        }
    }
}
