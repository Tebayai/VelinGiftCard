<?php

declare(strict_types=1);

namespace App\Tests\Enum;

use App\Entity\GiftCard;
use App\Enum\TunnelStep;
use PHPUnit\Framework\TestCase;

final class TunnelStepTest extends TestCase
{
    public function testStepsAreNumberedInTheirDeclarationOrder(): void
    {
        foreach (TunnelStep::cases() as $index => $step) {
            self::assertSame($index + 1, $step->number());
        }
    }

    public function testEachStepPointsToItsNeighbours(): void
    {
        self::assertNull(TunnelStep::Theme->previous());
        self::assertSame(TunnelStep::Amount, TunnelStep::Theme->next());
        self::assertSame(TunnelStep::Theme, TunnelStep::Amount->previous());
        self::assertSame(TunnelStep::Message, TunnelStep::Recipient->next());
        self::assertNull(TunnelStep::Message->next());
    }

    public function testOnlyTheLastStepIsLast(): void
    {
        self::assertSame(
            [TunnelStep::Message],
            array_values(array_filter(TunnelStep::cases(), static fn (TunnelStep $step): bool => $step->isLast())),
        );
    }

    /** Les valeurs sont des segments d'URL : en français, sans accent ni espace. */
    public function testSlugsAreUrlSafe(): void
    {
        foreach (TunnelStep::cases() as $step) {
            self::assertMatchesRegularExpression('/^[a-z]+$/', $step->value);
        }
    }

    public function testEachStepValidatesItsOwnGroup(): void
    {
        self::assertSame(
            [GiftCard::STEP_THEME, GiftCard::STEP_AMOUNT, GiftCard::STEP_RECIPIENT, GiftCard::STEP_MESSAGE],
            array_map(static fn (TunnelStep $step): string => $step->validationGroup(), TunnelStep::cases()),
        );
    }
}
