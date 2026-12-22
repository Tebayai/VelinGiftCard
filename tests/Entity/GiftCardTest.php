<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use PHPUnit\Framework\TestCase;

final class GiftCardTest extends TestCase
{
    public function testStartsAsAnUnsentDraft(): void
    {
        $card = new GiftCard('K7M2QX9TPA4B');

        self::assertSame(CardStatus::Draft, $card->getStatus());
        self::assertNull($card->getSendAt());
        self::assertNull($card->getSentAt());
        self::assertFalse($card->isScheduled());
        self::assertFalse($card->isSent());
    }

    public function testFormatsTheCodeInGroupsOfFourWithoutChangingIt(): void
    {
        $card = new GiftCard('K7M2QX9TPA4B');

        self::assertSame('K7M2-QX9T-PA4B', $card->getFormattedCode());
        // L'URL, elle, reste sans tirets.
        self::assertSame('K7M2QX9TPA4B', $card->getCode());
    }

    public function testSchedulingSetsBothStatusAndDate(): void
    {
        $sendAt = new \DateTimeImmutable('+3 days');
        $card = (new GiftCard('K7M2QX9TPA4B'))->scheduleFor($sendAt);

        self::assertSame(CardStatus::Scheduled, $card->getStatus());
        self::assertSame($sendAt, $card->getSendAt());
        self::assertTrue($card->isScheduled());
    }

    public function testUnschedulingClearsTheDate(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->scheduleFor(new \DateTimeImmutable('+3 days'));

        $card->unschedule();

        self::assertSame(CardStatus::Draft, $card->getStatus());
        self::assertNull($card->getSendAt(), 'Une carte non programmée ne doit pas garder sa date d\'envoi.');
    }

    public function testMarkingAsSentRecordsTheMoment(): void
    {
        $sentAt = new \DateTimeImmutable('2026-12-25 08:00:00');
        $card = (new GiftCard('K7M2QX9TPA4B'))->markSent($sentAt);

        self::assertSame(CardStatus::Sent, $card->getStatus());
        self::assertSame($sentAt, $card->getSentAt());
        self::assertTrue($card->isSent());
    }

    /**
     * Une carte programmée puis envoyée garde sa date de programmation (c'est une trace),
     * mais ne doit plus être proposée à l'envoi.
     */
    public function testAScheduledCardStopsBeingScheduledOnceSent(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->scheduleFor(new \DateTimeImmutable('+1 day'));

        $card->markSent();

        self::assertFalse($card->isScheduled());
        self::assertTrue($card->isSent());
    }

    public function testRescheduledCardForgetsItsPreviousSending(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->markSent();

        $card->scheduleFor(new \DateTimeImmutable('+1 day'));

        self::assertNull($card->getSentAt(), 'Une carte reprogrammée ne doit pas prétendre avoir déjà été envoyée.');
    }

    /**
     * « Due » veut dire : l'heure est passée et la carte n'est pas partie. C'est ce
     * que sélectionne le Scheduler, et ce que la page de confirmation appelle
     * « part dans quelques instants ».
     */
    public function testACardIsDueOnceItsHourHasPassed(): void
    {
        $card = new GiftCard('K7M2QX9TPA4B');
        self::assertFalse($card->isDue(), 'Aucun envoi demandé.');

        $card->scheduleFor(new \DateTimeImmutable('+1 day'));
        self::assertFalse($card->isDue(), 'Programmée pour plus tard.');

        $card->scheduleFor(new \DateTimeImmutable('-1 second'));
        self::assertTrue($card->isDue());

        $card->markSent();
        self::assertFalse($card->isDue(), 'Déjà partie.');
    }

    public function testKeepsTheCreationDateItIsGiven(): void
    {
        $createdAt = new \DateTimeImmutable('2026-01-15 10:00:00');

        self::assertSame($createdAt, (new GiftCard('K7M2QX9TPA4B', $createdAt))->getCreatedAt());
    }
}
