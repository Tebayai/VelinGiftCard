<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

/**
 * Le pied de page, dans ses deux modes.
 *
 * La mention « marque fictive · aucun paiement » est la seule chose que les deux modes
 * ont en commun, et c'est voulu : Vélin n'existe pas, cela doit se lire partout.
 */
final class FooterTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    public function testTheFullFooterCarriesItsThreeBlocks(): void
    {
        $html = (string) $this->renderTwigComponent('Footer');

        self::assertStringContainsString('Une attention qui se garde.', $html);
        self::assertStringContainsString('Le site', $html);
        self::assertStringContainsString('Le projet', $html);

        foreach (['/', '/creer', '/a-propos', '/accessibilite'] as $url) {
            self::assertStringContainsString('href="'.$url.'"', $html, $url.' est lié.');
        }
        self::assertStringContainsString('github.com/Tebayai/VelinGiftCard', $html);
    }

    /**
     * Deux repères de navigation sur la même page : chacun doit porter un nom, et par
     * `aria-label` plutôt que par un identifiant — le styleguide rend un second pied de
     * page, et deux fois le même `id` n'en serait plus un.
     */
    public function testEachNavigationBlockIsNamed(): void
    {
        $html = (string) $this->renderTwigComponent('Footer');

        self::assertSame(2, substr_count($html, '<nav aria-label='));
        self::assertStringContainsString('aria-label="Le site"', $html);
        self::assertStringContainsString('aria-label="Le projet"', $html);
    }

    /** Le destinataire vient voir sa carte : la marque, l'accessibilité, la mention. */
    public function testTheCompactFooterDropsEverythingButTheEssentials(): void
    {
        $html = (string) $this->renderTwigComponent('Footer', ['compact' => true]);

        self::assertStringContainsString('href="/accessibilite"', $html);
        self::assertStringNotContainsString('Code source', $html);
        self::assertStringNotContainsString('À propos', $html);
        self::assertStringNotContainsString('<nav', $html);
    }

    public function testBothModesKeepTheFictionalBrandNotice(): void
    {
        foreach ([[], ['compact' => true]] as $props) {
            $html = (string) $this->renderTwigComponent('Footer', $props);

            self::assertStringContainsString('Marque fictive', $html);
            self::assertStringContainsString('aucun paiement', $html);
            self::assertStringContainsString(date('Y'), $html);
        }
    }

    /** Cibles tactiles de 44 px, et anneau de focus en or clair : le bordeaux disparaîtrait. */
    public function testFooterLinksAreReachable(): void
    {
        $html = (string) $this->renderTwigComponent('Footer');

        self::assertStringContainsString('min-h-[44px]', $html);
        self::assertStringContainsString('focus-visible:ring-or-clair', $html);
        self::assertStringNotContainsString('focus-visible:ring-bordeaux', $html);
    }

    /** `or` est décoratif (2,69:1) : jamais sur du texte ni sur un soulignement porteur. */
    public function testNoDecorativeGoldOnText(): void
    {
        foreach ([[], ['compact' => true]] as $props) {
            $html = (string) $this->renderTwigComponent('Footer', $props);

            self::assertStringNotContainsString('text-or"', $html);
            self::assertStringNotContainsString('text-or ', $html);
            self::assertStringNotContainsString('decoration-or ', $html);
        }
    }
}
