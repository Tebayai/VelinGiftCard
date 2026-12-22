<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Message\SendCardEmail;
use App\MessageHandler\SendCardEmailHandler;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;

/**
 * La seule porte d'envoi. Deux messages peuvent viser la même carte — l'envoi immédiat
 * et le balayage du Scheduler se croisent, une tentative de Messenger peut rejouer :
 * le handler doit rester sans effet la seconde fois.
 */
final class SendCardEmailHandlerTest extends KernelTestCase
{
    use MailerAssertionsTrait;

    private const string CODE = 'K7M2QX9TPA4B';

    private EntityManagerInterface $entityManager;
    private SendCardEmailHandler $handler;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->handler = $container->get(SendCardEmailHandler::class);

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

    public function testADueCardIsSent(): void
    {
        $card = $this->saveCard();
        $card->scheduleFor(new \DateTimeImmutable('-1 minute'));
        $this->entityManager->flush();

        ($this->handler)(new SendCardEmail(self::CODE));

        self::assertEmailCount(1);
        self::assertSame(CardStatus::Sent, $card->getStatus());
    }

    public function testTheSameCardIsNeverSentTwice(): void
    {
        $this->saveCard();

        ($this->handler)(new SendCardEmail(self::CODE));
        ($this->handler)(new SendCardEmail(self::CODE));

        self::assertEmailCount(1);
    }

    public function testAnUnknownCodeSendsNothingAndRaisesNothing(): void
    {
        ($this->handler)(new SendCardEmail('ZZZZZZZZZZZZ'));

        self::assertEmailCount(0);
    }

    private function saveCard(): GiftCard
    {
        $card = (new GiftCard(self::CODE))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi, Camille, avec toute mon affection.');

        $this->entityManager->persist($card);
        $this->entityManager->flush();

        return $card;
    }
}
