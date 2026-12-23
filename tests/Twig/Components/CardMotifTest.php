<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\Theme;
use App\Twig\Components\CardMotif;
use PHPUnit\Framework\TestCase;

final class CardMotifTest extends TestCase
{
    public function testAnAnimatedPathAlwaysCarriesItsReducedMotionGuard(): void
    {
        // L'animation `draw` est déclarée `both` : sans ce garde-fou, le tracé
        // resterait invisible pour qui a demandé moins d'animations.
        $motif = new CardMotif();

        self::assertStringContainsString('animate-draw', $motif->drawn());
        self::assertStringContainsString('motion-reduce:animate-none', $motif->drawn());
    }

    public function testAtRestNoAnimationClassIsRendered(): void
    {
        $motif = new CardMotif();
        $motif->animated = false;

        self::assertSame('', $motif->drawn());
    }

    public function testOnlyTheChosenMotifIsRendered(): void
    {
        $motif = new CardMotif();
        $motif->theme = Theme::Noel;

        self::assertSame([Theme::Noel], $motif->motifs());
    }

    public function testTheLivePreviewCarriesTheThreeMotifs(): void
    {
        $motif = new CardMotif();
        $motif->all = true;

        self::assertSame(Theme::cases(), $motif->motifs());

        // La ligne au-dessus suit l'enum si un quatrième thème arrive ; celle-ci
        // non, et c'est le but : la charte en pose trois, un quatrième doit faire
        // échouer un test plutôt que passer inaperçu.
        // @phpstan-ignore staticMethod.alreadyNarrowedType
        self::assertCount(3, $motif->motifs());
    }

    public function testThemeAcceptsItsShortStringForm(): void
    {
        $motif = new CardMotif();
        $motif->mount('anniversaire');

        self::assertSame(Theme::Anniversaire, $motif->theme);
    }

    public function testUnknownThemeFailsLoudly(): void
    {
        $this->expectException(\ValueError::class);

        (new CardMotif())->mount('halloween');
    }
}
