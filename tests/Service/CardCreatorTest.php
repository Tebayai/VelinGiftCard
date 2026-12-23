<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Repository\GiftCardRepository;
use App\Service\CardCreator;
use App\Service\CardDraft;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Le seul endroit du site qui écrit une carte en base.
 *
 * Tout le tunnel se passe en session ; `CardCreator::create()` est le moment où la
 * carte existe pour de bon. S'il se trompe, le site enregistre une ligne incomplète
 * ou perd le brouillon sans rien écrire — et ni l'un ni l'autre ne se voit à l'écran.
 */
final class CardCreatorTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private GiftCardRepository $cards;
    private CardCreator $creator;
    private CardDraft $draft;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        // Le brouillon lit la session : sans requête courante, il n'y en a pas.
        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        $container->get(RequestStack::class)->push($request);

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->cards = $container->get(GiftCardRepository::class);
        $this->creator = $container->get(CardCreator::class);
        $this->draft = $container->get(CardDraft::class);

        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testWritesTheCardWithARealCodeAndKeepsEveryChoice(): void
    {
        $created = $this->creator->create($this->completedCard());

        $stored = $this->cards->findOneByCode($created->getCode());

        self::assertNotNull($stored, 'La carte doit être en base après la création.');
        self::assertSame(Theme::Noel, $stored->getTheme());
        self::assertSame(75, $stored->getAmount());
        self::assertSame('Camille', $stored->getRecipientFirstName());
        self::assertSame('camille@exemple.fr', $stored->getRecipientEmail());
        self::assertSame('Julien', $stored->getSenderName());
        self::assertSame(Tone::Chaleureux, $stored->getTone());
        self::assertSame('Pour ton nouveau départ.', $stored->getMessage());
    }

    /**
     * Le code vide du brouillon ne doit pas survivre à l'écriture : c'est lui qui
     * sert d'adresse publique à la carte.
     */
    public function testReplacesTheEmptyDraftCodeWithAGeneratedOne(): void
    {
        $completed = $this->completedCard();

        self::assertSame('', $completed->getCode(), 'Le brouillon n\'a pas de code.');

        $created = $this->creator->create($completed);

        self::assertSame(12, \strlen($created->getCode()));
        self::assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $created->getCode());
    }

    /** Deux cartes créées à la suite ne doivent jamais partager leur adresse. */
    public function testGivesEachCardItsOwnCode(): void
    {
        $first = $this->creator->create($this->completedCard());
        $second = $this->creator->create($this->completedCard());

        self::assertNotSame($first->getCode(), $second->getCode());
        self::assertSame(2, $this->cards->count([]));
    }

    /**
     * Sans ce nettoyage, revenir sur `/creer` après un envoi rouvrirait le tunnel
     * sur la carte de quelqu'un d'autre, sur un poste partagé.
     */
    public function testEmptiesTheDraftOnceTheCardIsWritten(): void
    {
        $this->creator->create($this->completedCard());

        $after = $this->draft->card();

        self::assertNull($after->getTheme());
        self::assertNull($after->getAmount());
        self::assertNull($after->getRecipientFirstName());
        self::assertNull($after->getMessage());
    }

    /** Une carte neuve est en brouillon : ni programmée, ni envoyée. */
    public function testTheNewCardIsNotScheduledYet(): void
    {
        $created = $this->creator->create($this->completedCard());

        self::assertSame(CardStatus::Draft, $created->getStatus());
        self::assertNull($created->getSendAt());
        self::assertNull($created->getSentAt());
    }

    private function completedCard(): GiftCard
    {
        return (new GiftCard(''))
            ->setTheme(Theme::Noel)
            ->setAmount(75)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour ton nouveau départ.');
    }
}
