<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\ButtonVariant;
use App\Twig\Components\Button;
use PHPUnit\Framework\TestCase;

final class ButtonTest extends TestCase
{
    public function testRendersAsButtonByDefaultAndAsLinkWithHref(): void
    {
        $button = new Button();
        self::assertSame('button', $button->tag());

        $button->href = '/carte/abc/pdf';
        self::assertSame('a', $button->tag());
    }

    public function testVariantsCarryDistinctBackgrounds(): void
    {
        $primary = new Button();
        $primary->variant = ButtonVariant::Primary;
        self::assertStringContainsString('bg-bordeaux', $primary->classes());

        $secondary = new Button();
        $secondary->variant = ButtonVariant::Secondary;
        self::assertStringContainsString('border-bordeaux', $secondary->classes());
        self::assertStringNotContainsString('bg-bordeaux ', $secondary->classes());
    }

    public function testEveryVariantKeepsAVisibleFocusRing(): void
    {
        foreach (ButtonVariant::cases() as $variant) {
            $button = new Button();
            $button->variant = $variant;

            self::assertStringContainsString(
                'focus-visible:ring-bordeaux',
                $button->classes(),
                \sprintf('La variante « %s » perd son anneau de focus.', $variant->value),
            );
        }
    }

    public function testDisabledStateOverridesTheVariantColours(): void
    {
        $button = new Button();
        $button->variant = ButtonVariant::Primary;
        $button->disabled = true;

        self::assertStringContainsString('bg-beige-100', $button->classes());
        self::assertStringContainsString('cursor-not-allowed', $button->classes());
        self::assertStringNotContainsString('hover:bg-bordeaux-profond', $button->classes());
    }

    public function testVariantAcceptsItsShortStringForm(): void
    {
        $button = new Button();
        $button->mount('secondary');

        self::assertSame(ButtonVariant::Secondary, $button->variant);
    }

    public function testUnknownVariantFailsLoudly(): void
    {
        $this->expectException(\ValueError::class);

        (new Button())->mount('bleu');
    }
}
