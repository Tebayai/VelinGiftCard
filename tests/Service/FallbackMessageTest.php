<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftCard;
use App\Enum\Tone;
use App\Service\FallbackMessage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FallbackMessageTest extends TestCase
{
    /** @return iterable<string, array{Tone}> */
    public static function tones(): iterable
    {
        foreach (Tone::cases() as $tone) {
            yield $tone->value => [$tone];
        }
    }

    #[DataProvider('tones')]
    public function testAddressesTheRecipientByName(Tone $tone): void
    {
        $message = (new FallbackMessage())->for($tone, 'Camille');

        self::assertStringContainsString('Camille', $message);
        self::assertLessThanOrEqual(GiftCard::MAX_MESSAGE_LENGTH, mb_strlen($message));
    }

    /**
     * Le plus long prénom accepté (80 caractères) ne doit jamais produire un message
     * refusé à l'étape 4. Accents compris : on compte des caractères, pas des octets.
     */
    #[DataProvider('tones')]
    public function testStaysWithinTheCardLimitWithTheLongestFirstName(Tone $tone): void
    {
        $message = (new FallbackMessage())->for($tone, str_repeat('é', 80));

        self::assertLessThanOrEqual(GiftCard::MAX_MESSAGE_LENGTH, mb_strlen($message));
    }

    /** Au-delà de la limite, la version sans prénom prend le relais. */
    public function testDropsTheFirstNameRatherThanOverflowing(): void
    {
        $tooLong = str_repeat('a', GiftCard::MAX_MESSAGE_LENGTH);

        self::assertSame(
            'Pour toi, avec toute mon affection.',
            (new FallbackMessage())->for(Tone::Chaleureux, $tooLong),
        );
    }

    #[DataProvider('tones')]
    public function testWorksWithoutAFirstName(Tone $tone): void
    {
        $fallback = new FallbackMessage();

        self::assertSame($fallback->for($tone, null), $fallback->for($tone, '   '));
        self::assertStringNotContainsString('%s', $fallback->for($tone, null));
    }

    public function testEachToneHasItsOwnWording(): void
    {
        $fallback = new FallbackMessage();
        $messages = array_map(static fn (Tone $tone): string => $fallback->for($tone, 'Camille'), Tone::cases());

        self::assertCount(\count(Tone::cases()), array_unique($messages));
    }
}
