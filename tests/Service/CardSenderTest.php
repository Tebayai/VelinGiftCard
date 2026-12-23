<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Message\SendCardEmail;
use App\Repository\GiftCardRepository;
use App\Service\CardSender;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * L'envoi immédiat, et la décision D9 qui le définit.
 *
 * « Maintenant » n'est pas un chemin à part : c'est un envoi **programmé à
 * l'instant même**. La base porte l'intention, et le Scheduler rattraperait la
 * carte même si le message se perdait en route. Rien d'autre ne tenait cette
 * décision : un futur raccourci qui dispatcherait sans écrire la date passerait
 * tous les autres tests du projet, et perdrait silencieusement les cartes à
 * chaque message égaré.
 */
final class CardSenderTest extends KernelTestCase
{
    private const string CODE = 'K7M2QX9TPA4B';

    private EntityManagerInterface $entityManager;
    private GiftCardRepository $cards;
    private CardSender $sender;
    private InMemoryTransport $transport;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->cards = $container->get(GiftCardRepository::class);
        $this->sender = $container->get(CardSender::class);

        $transport = $container->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $this->transport = $transport;

        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /** Le cœur de D9 : la base porte la date avant que le message ne parte. */
    public function testRecordsTheIntentInTheDatabaseBeforeQueueingAnything(): void
    {
        $before = new \DateTimeImmutable();

        $this->sender->sendNow($this->storedCard());

        $stored = $this->cards->findOneByCode(self::CODE);

        self::assertNotNull($stored);
        self::assertSame(CardStatus::Scheduled, $stored->getStatus());

        $sendAt = $stored->getSendAt();

        self::assertNotNull($sendAt, 'Sans date en base, le Scheduler ne rattrape rien.');
        self::assertGreaterThanOrEqual($before, $sendAt);
        self::assertLessThanOrEqual(new \DateTimeImmutable(), $sendAt);
    }

    /** Le message ne porte que le code : le worker relit la carte lui-même. */
    public function testQueuesOneMessageCarryingOnlyTheCode(): void
    {
        $this->sender->sendNow($this->storedCard());

        $sent = $this->transport->getSent();

        self::assertCount(1, $sent);

        $message = $sent[0]->getMessage();

        self::assertInstanceOf(SendCardEmail::class, $message);
        self::assertSame(self::CODE, $message->code);
    }

    /** L'envoi est demandé, pas effectué : marquer la carte revient au worker. */
    public function testDoesNotMarkTheCardAsSentItself(): void
    {
        $this->sender->sendNow($this->storedCard());

        $stored = $this->cards->findOneByCode(self::CODE);

        self::assertNotNull($stored);
        self::assertNull($stored->getSentAt());
        self::assertNotSame(CardStatus::Sent, $stored->getStatus());
    }

    private function storedCard(): GiftCard
    {
        $card = (new GiftCard(self::CODE))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi.');

        $this->entityManager->persist($card);
        $this->entityManager->flush();

        return $card;
    }
}
