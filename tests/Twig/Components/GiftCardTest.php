<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\Theme;
use App\Twig\Components\GiftCard;
use PHPUnit\Framework\TestCase;

final class GiftCardTest extends TestCase
{
    public function testAnEmptyDraftShowsItsPlaceholdersRatherThanNothing(): void
    {
        $card = new GiftCard();

        self::assertSame(GiftCard::MESSAGE_PLACEHOLDER, $card->messageText());
        self::assertSame(GiftCard::SENDER_PLACEHOLDER, $card->senderText());
        self::assertSame(GiftCard::AMOUNT_PLACEHOLDER, $card->amountText());
    }

    public function testBlankValuesCountAsEmpty(): void
    {
        $card = new GiftCard();
        $card->message = "   \n ";
        $card->sender = ' ';

        self::assertSame(GiftCard::MESSAGE_PLACEHOLDER, $card->messageText());
        self::assertSame(GiftCard::SENDER_PLACEHOLDER, $card->senderText());
    }

    public function testFilledValuesAreReturnedUntouched(): void
    {
        $card = new GiftCard();
        $card->message = 'Pour toi, Camille.';
        $card->sender = 'Julien';
        $card->amount = 500;

        self::assertSame('Pour toi, Camille.', $card->messageText());
        self::assertSame('Julien', $card->senderText());
        self::assertSame('500', $card->amountText());
    }

    public function testAZeroAmountIsStillAnAmount(): void
    {
        $card = new GiftCard();
        $card->amount = 0;

        // Le montant minimal est 10 €, mais 0 ne doit pas se comporter comme « non renseigné ».
        self::assertSame('0', $card->amountText());
    }

    public function testTheTextRisesOnlyWhenTheCardIsAnimated(): void
    {
        $card = new GiftCard();
        self::assertStringContainsString('animate-rise', $card->risen());
        self::assertStringContainsString('motion-reduce:animate-none', $card->risen());

        $card->animated = false;
        self::assertSame('', $card->risen());
    }

    public function testThemeAcceptsItsShortStringForm(): void
    {
        $card = new GiftCard();
        $card->mount('noel');

        self::assertSame(Theme::Noel, $card->theme);
    }

    public function testAMissingThemeKeepsTheDefaultRatherThanBreaking(): void
    {
        // L'aperçu du tunnel passe `card.theme`, nul tant que l'étape 1 n'est pas faite.
        $card = new GiftCard();
        $card->mount(null);

        self::assertSame(Theme::Classique, $card->theme);
    }

    public function testUnknownThemeFailsLoudly(): void
    {
        $this->expectException(\ValueError::class);

        (new GiftCard())->mount('halloween');
    }
}
