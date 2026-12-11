<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\AlertVariant;
use App\Twig\Components\Alert;
use PHPUnit\Framework\TestCase;

final class AlertTest extends TestCase
{
    /**
     * WCAG 1.4.1 : la couleur ne doit jamais être le seul véhicule de
     * l'information. Chaque variante doit donc apporter une icône ET un
     * préfixe lu par les lecteurs d'écran.
     */
    public function testEveryVariantCarriesMoreThanItsColour(): void
    {
        foreach (AlertVariant::cases() as $variant) {
            $alert = new Alert();
            $alert->variant = $variant;

            self::assertNotSame('', $variant->screenReaderPrefix());
            self::assertStringContainsString('rounded-carte', $alert->classes());
        }

        self::assertNotSame(
            AlertVariant::Error->icon(),
            AlertVariant::Success->icon(),
            'Deux variantes ne peuvent pas partager la même icône.',
        );
    }

    public function testVariantAcceptsItsShortStringForm(): void
    {
        $alert = new Alert();
        $alert->mount('success');

        self::assertSame(AlertVariant::Success, $alert->variant);
    }
}
