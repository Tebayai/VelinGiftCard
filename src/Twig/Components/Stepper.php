<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\StepperOrientation;
use App\Enum\TunnelStep;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Progression du tunnel, toujours dans un <ol>, `aria-current="step"` sur l'étape active.
 *
 * Vertical (mobile, wireframes S1 à S4) : les étapes terminées se replient en une ligne
 * avec « Modifier », l'étape active contient le formulaire passé entre les balises.
 *
 *     <twig:Stepper :current="step" :summaries="summaries" :headingLevel="1">
 *         … champs de l'étape …
 *     </twig:Stepper>
 *
 * Horizontal (desktop, wireframe D1) : une barre de progression seule.
 *
 *     <twig:Stepper orientation="horizontal" :current="step" :summaries="summaries"
 *                   class="hidden md:block" />
 *
 * Une page du tunnel pose les deux. À partir de `md:`, le stepper vertical ne garde que
 * le contenu de l'étape active et la barre horizontale prend le relais : une seule
 * progression complète est visible, donc exposée aux lecteurs d'écran, à chaque largeur.
 */
#[AsTwigComponent]
final class Stepper
{
    public StepperOrientation $orientation = StepperOrientation::Vertical;

    public TunnelStep $current = TunnelStep::Theme;

    /**
     * Résumé des étapes terminées, par valeur d'étape : ['theme' => 'Classique'].
     * Une étape présente ici (et qui n'est pas l'étape active) est affichée comme terminée.
     *
     * @var array<string, string>
     */
    public array $summaries = [];

    /** Niveau du titre de l'étape active : 1 dans le tunnel, 2 ou plus dans le styleguide. */
    public int $headingLevel = 2;

    /**
     * Accepte la forme courte (`orientation="horizontal"`, `current="montant"`) aussi
     * bien que l'énumération. Une valeur inconnue lève une erreur immédiate.
     */
    public function mount(
        string|StepperOrientation|null $orientation = null,
        string|TunnelStep|null $current = null,
    ): void {
        if (null !== $orientation) {
            $this->orientation = $orientation instanceof StepperOrientation ? $orientation : StepperOrientation::from($orientation);
        }
        if (null !== $current) {
            $this->current = $current instanceof TunnelStep ? $current : TunnelStep::from($current);
        }
    }

    /** @return list<TunnelStep> */
    public function steps(): array
    {
        return TunnelStep::cases();
    }

    public function total(): int
    {
        return \count(TunnelStep::cases());
    }

    public function isCurrent(TunnelStep $step): bool
    {
        return $step === $this->current;
    }

    public function isDone(TunnelStep $step): bool
    {
        return !$this->isCurrent($step) && isset($this->summaries[$step->value]);
    }

    public function summary(TunnelStep $step): string
    {
        return $this->summaries[$step->value] ?? '';
    }

    public function isHorizontal(): bool
    {
        return StepperOrientation::Horizontal === $this->orientation;
    }

    /**
     * Pastille numérotée. Seul cas où `rounded-full` est permis par la charte.
     * L'étape active est cerclée de bordeaux et non d'or : `or` ne porte jamais
     * une information, même doublée par le texte.
     */
    public function markerClasses(TunnelStep $step): string
    {
        $base = $this->isHorizontal()
            ? 'grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm'
            : 'absolute -left-3 top-0 grid h-6 w-6 place-items-center rounded-full text-xs';

        return $base.' '.match (true) {
            $this->isCurrent($step) => 'border-2 border-bordeaux bg-beige-50 font-medium text-bordeaux',
            $this->isDone($step) => 'bg-bordeaux text-beige-50',
            default => 'border border-bordure bg-beige-50 text-chaud',
        };
    }
}
