<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\ButtonVariant;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Bouton ou lien d'action.
 *
 * <twig:Button variant="primary">Continuer</twig:Button>
 * <twig:Button variant="secondary" href="/carte/abc/pdf">Télécharger le PDF</twig:Button>
 * <twig:Button variant="link">Régénérer le message</twig:Button>
 *
 * Largeur : passer la classe voulue, elle est fusionnée avec les classes de base.
 * <twig:Button class="w-full">…</twig:Button>
 */
#[AsTwigComponent]
final class Button
{
    public ButtonVariant $variant = ButtonVariant::Primary;

    /** Rendu en <a> si une URL est donnée, en <button> sinon. */
    public ?string $href = null;

    /** Ignoré quand `href` est défini. */
    public string $type = 'button';

    /**
     * Désactivation annoncée par `aria-disabled`, pas par l'attribut `disabled` :
     * le bouton reste atteignable au clavier et reste lu par les lecteurs d'écran,
     * ce qui évite qu'il « disparaisse » de la navigation. Conséquence : il reste
     * cliquable côté navigateur, le blocage réel se fait côté serveur.
     */
    public bool $disabled = false;

    /** Texte du bouton. Ignoré si un contenu est passé entre les balises. */
    public ?string $label = null;

    /**
     * Accepte la valeur courte (`variant="…"`) aussi bien que l'énumération.
     * PropertyAccess ne convertit pas les chaînes en enum : sans ce mount,
     * seule la forme `:variant="…"` fonctionnerait. Une valeur inconnue
     * lève une erreur immédiate, ce qui est tout l'intérêt du typage.
     */
    public function mount(string|ButtonVariant|null $variant = null): void
    {
        if (null !== $variant) {
            $this->variant = $variant instanceof ButtonVariant ? $variant : ButtonVariant::from($variant);
        }
    }

    public function tag(): string
    {
        return null !== $this->href ? 'a' : 'button';
    }

    public function classes(): string
    {
        if (ButtonVariant::Link === $this->variant) {
            return 'inline-flex min-h-[44px] items-center px-1 text-bordeaux underline underline-offset-4 decoration-or-fonce '
                .'transition-colors duration-300 ease-velin hover:decoration-bordeaux rounded-champ '
                .$this->focusClasses();
        }

        // `min-h-12` et non `h-12` : à 320 px, « Envoyer la carte » tient sur deux lignes,
        // et une hauteur fixe en coupait la seconde. Le bouton grandit, le texte reste lu.
        $base = 'inline-flex min-h-12 items-center justify-center px-8 py-2 text-center text-sm font-medium '
            .'uppercase tracking-[.16em] rounded-champ transition-colors duration-300 ease-velin '
            .$this->focusClasses();

        if ($this->disabled) {
            // État désactivé commun aux deux variantes : aplat beige, texte gris chaud.
            return $base.' border border-bordure bg-beige-100 text-chaud cursor-not-allowed';
        }

        return $base.' '.match ($this->variant) {
            ButtonVariant::Primary => 'bg-bordeaux text-beige-50 hover:bg-bordeaux-profond',
            ButtonVariant::Secondary => 'border border-bordeaux text-bordeaux hover:bg-beige-100',
            // `Link` n'arrive jamais ici : la variante sort en haut de la méthode.
            ButtonVariant::Or => 'bg-or-clair text-bordeaux-profond hover:bg-beige-100',
        };
    }

    /**
     * L'anneau de focus doit se détacher du fond sur lequel le bouton est posé :
     * bordeaux sur fond clair, or clair sur fond bordeaux. Sans quoi la variante
     * `or` aurait un focus invisible, ce qui est un défaut d'accessibilité.
     */
    private function focusClasses(): string
    {
        $ring = ButtonVariant::Or === $this->variant
            ? 'focus-visible:ring-or-clair focus-visible:ring-offset-bordeaux-profond'
            : 'focus-visible:ring-bordeaux focus-visible:ring-offset-beige-50';

        return 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 '.$ring;
    }
}
