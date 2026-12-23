<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\RadioPills;
use PHPUnit\Framework\TestCase;

final class RadioPillsTest extends TestCase
{
    public function testStringValueMatchesItsOption(): void
    {
        $pills = new RadioPills();
        $pills->value = 'chaleureux';

        self::assertTrue($pills->isChecked('chaleureux'));
        self::assertFalse($pills->isChecked('complice'));
    }

    /**
     * Les clés numériques d'un tableau Twig arrivent en int côté PHP, alors
     * que la valeur sélectionnée peut venir d'un formulaire sous forme de
     * chaîne. La comparaison doit tenir les deux.
     */
    public function testNumericOptionMatchesWhateverItsType(): void
    {
        $pills = new RadioPills();
        $pills->value = '50';
        self::assertTrue($pills->isChecked(50));

        $pills->value = 50;
        self::assertTrue($pills->isChecked('50'));
    }

    public function testNothingIsCheckedWithoutAValue(): void
    {
        $pills = new RadioPills();

        self::assertFalse($pills->isChecked('chaleureux'));
        self::assertFalse($pills->isChecked(0));
    }

    public function testLargePillsStayAtLeastAsTallAsTheTouchTarget(): void
    {
        $pills = new RadioPills();
        self::assertStringContainsString('min-h-[44px]', $pills->pillClasses());

        $pills->large = true;

        // PHPStan déplie pillClasses() et voit la chaîne d'aujourd'hui. L'assertion
        // garde la cible tactile de 44 px contre la version de demain.
        // @phpstan-ignore staticMethod.alreadyNarrowedType
        self::assertStringContainsString('min-h-[44px]', $pills->pillClasses());
        self::assertStringContainsString('font-titre', $pills->pillClasses());
    }

    public function testColumnsChooseTheLayout(): void
    {
        $pills = new RadioPills();
        self::assertStringContainsString('flex-wrap', $pills->layoutClasses());

        $pills->columns = 2;
        self::assertStringContainsString('grid-cols-2', $pills->layoutClasses());
    }
}
