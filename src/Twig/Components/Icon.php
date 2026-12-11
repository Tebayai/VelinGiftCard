<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\IconName;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Icône décorative au trait.
 *
 * Toujours `aria-hidden` : le sens est porté par le texte voisin. La taille
 * et la couleur viennent de l'appelant via `class`, qui est obligatoire :
 * le composant ne pose aucune taille par défaut.
 *
 * <twig:Icon name="warning" class="h-4 w-4 shrink-0" />
 */
#[AsTwigComponent]
final class Icon
{
    public IconName $name = IconName::Check;

    /**
     * Accepte la valeur courte (`name="…"`) aussi bien que l'énumération.
     * PropertyAccess ne convertit pas les chaînes en enum : sans ce mount,
     * seule la forme `:name="…"` fonctionnerait. Une valeur inconnue
     * lève une erreur immédiate, ce qui est tout l'intérêt du typage.
     */
    public function mount(string|IconName|null $name = null): void
    {
        if (null !== $name) {
            $this->name = $name instanceof IconName ? $name : IconName::from($name);
        }
    }
}
