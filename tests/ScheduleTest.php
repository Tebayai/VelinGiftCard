<?php

declare(strict_types=1);

namespace App\Tests;

use App\Message\SendDueCards;
use App\Schedule;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Scheduler\Generator\MessageContext;

/**
 * L'horloge de l'envoi programmé. Une tâche oubliée ici et les cartes datées ne
 * partiraient jamais, sans la moindre erreur nulle part.
 */
final class ScheduleTest extends KernelTestCase
{
    public function testTheDueCardsAreSweptEveryMinute(): void
    {
        self::bootKernel();

        $messages = self::getContainer()->get(Schedule::class)->getSchedule()->getRecurringMessages();

        self::assertCount(1, $messages);

        $trigger = $messages[0]->getTrigger();
        $midnight = new \DateTimeImmutable('2026-12-24 00:00:00');
        $context = new MessageContext('default', $messages[0]->getId(), $trigger, $midnight);

        self::assertInstanceOf(SendDueCards::class, iterator_to_array($messages[0]->getMessages($context))[0]);

        self::assertEquals(
            $midnight->modify('+1 minute'),
            $trigger->getNextRunDate($midnight),
            'La minute est la granularité de la saisie : ni plus fin, ni plus lâche.',
        );
    }
}
