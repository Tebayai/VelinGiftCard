<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Service\CardPdfRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le PDF (wireframe P1). Le gabarit se vérifie en HTML, où tout est lisible ;
 * de Dompdf on attend seulement un document d'une page, qui s'ouvre.
 */
final class CardPdfRendererTest extends KernelTestCase
{
    private const string CODE = 'K7M2QX9TPA4B';

    private CardPdfRenderer $renderer;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->renderer = self::getContainer()->get(CardPdfRenderer::class);
    }

    public function testTheDocumentCarriesTheCardAndItsCode(): void
    {
        $html = $this->renderer->html($this->card());

        self::assertStringContainsString('Pour toi, Camille, avec toute mon affection.', $html);
        self::assertStringContainsString('50 €', $html);
        self::assertStringContainsString('De la part de Julien', $html);
        self::assertStringContainsString('K7M2-QX9T-PA4B', $html, 'Le code est groupé par quatre.');
        self::assertStringContainsString('montant fictif', $html);
    }

    public function testTheDocumentRevealsNothingPrivate(): void
    {
        $html = $this->renderer->html($this->card());

        self::assertStringNotContainsString('camille@exemple.fr', $html);
        self::assertStringNotContainsString(self::CODE, $html, 'Seule la forme groupée est affichée.');
    }

    public function testUserTextIsEscaped(): void
    {
        $card = $this->card();
        $card->setMessage('<script>alert(1)</script>');

        $html = $this->renderer->html($card);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testEachThemeBringsItsOwnImage(): void
    {
        foreach (Theme::cases() as $theme) {
            $card = $this->card();
            $card->setTheme($theme);

            self::assertFileExists($this->renderer->motifPath($theme));
            self::assertStringContainsString($theme->value.'.png', $this->renderer->html($card));
        }
    }

    public function testItProducesASinglePagePdf(): void
    {
        $card = $this->card();
        // Les valeurs les plus longues que le modèle autorise : c'est là que ça déborde.
        $card->setMessage(str_repeat('Une attention qui se garde, ', 4).'et onze.')
            ->setAmount(GiftCard::MAX_AMOUNT)
            ->setSenderName('La famille Giraud-Delacroix-Vanderberghe');

        self::assertLessThanOrEqual(GiftCard::MAX_MESSAGE_LENGTH, mb_strlen((string) $card->getMessage()));

        $pdf = $this->renderer->render($card);

        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertGreaterThan(5000, \strlen($pdf), 'Un PDF avec une image et trois polices pèse plus que cela.');
        // « /Type /Pages » est le nœud de l'arbre, « /Type /Page » une feuille :
        // le premier contient le second, d'où la soustraction.
        $pages = substr_count($pdf, '/Type /Page') - substr_count($pdf, '/Type /Pages');
        self::assertSame(1, $pages, 'Le document doit tenir sur une seule page.');
    }

    public function testTheFileIsNamedAfterTheCard(): void
    {
        self::assertSame('velin-K7M2-QX9T-PA4B.pdf', $this->renderer->filename($this->card()));
    }

    private function card(): GiftCard
    {
        return (new GiftCard(self::CODE))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi, Camille, avec toute mon affection.');
    }
}
