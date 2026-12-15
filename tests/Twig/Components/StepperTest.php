<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\StepperOrientation;
use App\Enum\TunnelStep;
use App\Twig\Components\Stepper;
use PHPUnit\Framework\TestCase;

final class StepperTest extends TestCase
{
    public function testAcceptsTheShortForms(): void
    {
        $stepper = new Stepper();
        $stepper->mount('horizontal', 'montant');

        self::assertSame(StepperOrientation::Horizontal, $stepper->orientation);
        self::assertSame(TunnelStep::Amount, $stepper->current);
    }

    public function testRejectsAnUnknownStep(): void
    {
        $this->expectException(\ValueError::class);

        (new Stepper())->mount(null, 'paiement');
    }

    public function testAStepWithASummaryIsDoneUnlessItIsTheCurrentOne(): void
    {
        $stepper = new Stepper();
        $stepper->mount(null, TunnelStep::Theme);
        $stepper->summaries = ['theme' => 'Classique', 'montant' => '50 €'];

        self::assertFalse($stepper->isDone(TunnelStep::Theme), 'Étape active, même si elle a un résumé.');
        self::assertTrue($stepper->isDone(TunnelStep::Amount), 'Terminée, après l\'étape active.');
        self::assertFalse($stepper->isDone(TunnelStep::Recipient));
        self::assertSame('50 €', $stepper->summary(TunnelStep::Amount));
    }

    /** La charte interdit `or` pour une bordure qui porte une information. */
    public function testTheCurrentStepIsCircledInBordeauxNotGold(): void
    {
        $stepper = new Stepper();
        $stepper->mount(null, TunnelStep::Recipient);

        $classes = $stepper->markerClasses(TunnelStep::Recipient);

        self::assertStringContainsString('border-bordeaux', $classes);
        self::assertStringNotContainsString('border-or', $classes);
    }
}
