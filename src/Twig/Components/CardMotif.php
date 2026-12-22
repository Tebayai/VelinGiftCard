<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\Theme;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Motif décoratif d'un thème, dessiné au trait.
 *
 * <twig:CardMotif theme="noel" class="h-20 w-20 text-or-clair" />
 * <twig:CardMotif :theme="card.theme" :animated="false" class="h-full w-auto" />
 * <twig:CardMotif :theme="card.theme" :all="true" class="h-auto w-full" />
 *
 * Même convention qu'Icon : un seul gabarit, une branche par valeur de l'enum,
 * `stroke="currentColor"` pour que la couleur vienne du parent, et aucune classe
 * de taille par défaut — l'appelant la donne, sinon deux utilitaires de même
 * propriété se départageraient par l'ordre de la feuille compilée.
 *
 * Le motif est toujours `aria-hidden` : il est décoratif, le sens est porté par le
 * nom du thème (étape 1 du tunnel) ou par le contenu de la carte (page du destinataire).
 */
#[AsTwigComponent]
final class CardMotif
{
    public Theme $theme = Theme::Classique;

    /** À false, le tracé est dessiné d'emblée : c'est aussi le rendu sous `prefers-reduced-motion`. */
    public bool $animated = true;

    /**
     * Rend les trois motifs dans le même SVG, un seul visible, comme la charte.
     * Sert à l'aperçu en direct du tunnel : changer de thème ne coûte alors
     * qu'une classe à basculer, sans toucher au HTML.
     */
    public bool $all = false;

    /** Accepte la forme courte (`theme="noel"`) ; une valeur inconnue lève une erreur. */
    public function mount(string|Theme|null $theme = null): void
    {
        if (null !== $theme) {
            $this->theme = $theme instanceof Theme ? $theme : Theme::from($theme);
        }
    }

    /** @return list<Theme> */
    public function motifs(): array
    {
        return $this->all ? Theme::cases() : [$this->theme];
    }

    /**
     * Classes posées sur chaque tracé. `motion-reduce:animate-none` n'est pas une
     * option : l'animation `draw` est déclarée `both`, donc tant qu'elle s'applique
     * le tracé commence invisible. Sans elle, `stroke-dashoffset` retombe à sa
     * valeur par défaut, 0, et le motif est entier — ce qu'exige la charte.
     */
    public function drawn(): string
    {
        return $this->animated ? 'animate-draw motion-reduce:animate-none' : '';
    }
}
