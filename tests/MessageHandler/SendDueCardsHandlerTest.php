<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Message\SendCardEmail;
use App\Message\SendDueCards;
use App\MessageHandler\SendDueCardsHandler;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * L'horloge : elle ne décide que d'une chose, quelles cartes partent en file.
 * Le transport `async` est en mémoire en test (config/packages/test/messenger.yaml).
 */
final class SendDueCardsHandlerTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private SendDueCardsHandler $handler;
    private InMemoryTransport $transport;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->handler = $container->get(SendDueCardsHandler::class);
        $transport = $container->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $this->transport = $transport;

        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function tearDown(): void
    {
        $this->entityManager->close();
        parent::tearDown();
    }

    public function testOnlyCardsWhoseHourHasComeLeave(): void
    {
        $this->saveCard('AAAAAAAAAAAA', static fn (GiftCard $c) => $c->scheduleFor(new \DateTimeImmutable('-2 minutes')));
        $this->saveCard('BBBBBBBBBBBB', static fn (GiftCard $c) => $c->scheduleFor(new \DateTimeImmutable('-1 minute')));
        $this->saveCard('CCCCCCCCCCCC', static fn (GiftCard $c) => $c->scheduleFor(new \DateTimeImmutable('+1 day')));
        $this->saveCard('DDDDDDDDDDDD');                                      // enregistrée, aucun envoi demandé
        $this->saveCard('EEEEEEEEEEEE', static fn (GiftCard $c) => $c->markSent());

        ($this->handler)(new SendDueCards());

        $codes = [];

        foreach ($this->transport->getSent() as $envelope) {
            $message = $envelope->getMessage();
            self::assertInstanceOf(SendCardEmail::class, $message);
            $codes[] = $message->code;
        }

        // Les plus anciennes d'abord : si la file s'engorge, elles ne doublent pas.
        self::assertSame(['AAAAAAAAAAAA', 'BBBBBBBBBBBB'], $codes);
    }

    public function testNothingDueSendsNothing(): void
    {
        $this->saveCard('CCCCCCCCCCCC', static fn (GiftCard $c) => $c->scheduleFor(new \DateTimeImmutable('+1 day')));

        ($this->handler)(new SendDueCards());

        self::assertSame([], $this->transport->getSent());
    }

    public function testTheQueuedMessageIsASendCardEmail(): void
    {
        $this->saveCard('AAAAAAAAAAAA', static fn (GiftCard $c) => $c->scheduleFor(new \DateTimeImmutable('-1 minute')));

        ($this->handler)(new SendDueCards());

        $sent = $this->transport->getSent();
        self::assertCount(1, $sent);
        self::assertInstanceOf(SendCardEmail::class, $sent[0]->getMessage());
    }

    private function saveCard(string $code, ?callable $prepare = null): GiftCard
    {
        $card = (new GiftCard($code))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi, Camille, avec toute mon affection.');

        if (null !== $prepare) {
            $prepare($card);
        }

        $this->entityManager->persist($card);
        $this->entityManager->flush();

        return $card;
    }
}
