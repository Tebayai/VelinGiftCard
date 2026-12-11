<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Repository\GiftCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Seul test de cette étape à toucher une base de données : findDueForSending() est une
 * requête, elle ne se vérifie pas en mémoire. Le schéma est recréé à chaque test, dans
 * le fichier SQLite de l'environnement de test — aucune commande à lancer avant.
 */
final class GiftCardRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private GiftCardRepository $giftCards;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->giftCards = $container->get(GiftCardRepository::class);

        // API que Doctrine ORM 4 rendra obligatoire ; l'activer ici évite une dépréciation.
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

    public function testFindsACardByItsPublicCode(): void
    {
        $this->save($this->card('K7M2QX9TPA4B'));

        self::assertSame('K7M2QX9TPA4B', $this->giftCards->findOneByCode('K7M2QX9TPA4B')?->getCode());
        self::assertNull($this->giftCards->findOneByCode('3F8NRTVW2HJK'));
    }

    public function testCodeExistsAnswersWithoutLoadingTheCard(): void
    {
        $this->save($this->card('K7M2QX9TPA4B'));

        self::assertTrue($this->giftCards->codeExists('K7M2QX9TPA4B'));
        self::assertFalse($this->giftCards->codeExists('3F8NRTVW2HJK'));
    }

    /**
     * Le cœur de l'envoi programmé : ne prendre que les cartes programmées dont l'heure
     * est passée. Une carte non envoyée mais non programmée, une carte déjà partie, ou
     * une carte dont l'heure n'est pas venue ne doivent jamais sortir.
     */
    public function testOnlyReturnsScheduledCardsWhoseTimeHasCome(): void
    {
        $now = new \DateTimeImmutable('2026-12-25 08:00:00');

        $this->save($this->card('AAAAAAAAAAAA')->scheduleFor($now->modify('-1 hour')));
        $this->save($this->card('BBBBBBBBBBBB')->scheduleFor($now->modify('+1 hour')));
        $this->save($this->card('CCCCCCCCCCCC'));
        $this->save($this->card('DDDDDDDDDDDD')->markSent($now->modify('-1 day')));

        $due = $this->giftCards->findDueForSending($now);

        self::assertSame(['AAAAAAAAAAAA'], array_map(
            static fn (GiftCard $card): string => $card->getCode(),
            $due,
        ));
    }

    public function testACardDueExactlyNowIsIncluded(): void
    {
        $now = new \DateTimeImmutable('2026-12-25 08:00:00');
        $this->save($this->card('AAAAAAAAAAAA')->scheduleFor($now));

        self::assertCount(1, $this->giftCards->findDueForSending($now));
    }

    /** Les plus anciennes d'abord : un retard ne doit pas doubler la file. */
    public function testReturnsTheOldestFirst(): void
    {
        $now = new \DateTimeImmutable('2026-12-25 08:00:00');

        $this->save($this->card('BBBBBBBBBBBB')->scheduleFor($now->modify('-1 hour')));
        $this->save($this->card('AAAAAAAAAAAA')->scheduleFor($now->modify('-3 days')));
        $this->save($this->card('CCCCCCCCCCCC')->scheduleFor($now->modify('-10 minutes')));

        self::assertSame(
            ['AAAAAAAAAAAA', 'BBBBBBBBBBBB', 'CCCCCCCCCCCC'],
            array_map(static fn (GiftCard $card): string => $card->getCode(), $this->giftCards->findDueForSending($now)),
        );
    }

    public function testRespectsTheLimit(): void
    {
        $now = new \DateTimeImmutable('2026-12-25 08:00:00');

        foreach (['AAAAAAAAAAAA', 'BBBBBBBBBBBB', 'CCCCCCCCCCCC'] as $code) {
            $this->save($this->card($code)->scheduleFor($now->modify('-1 hour')));
        }

        self::assertCount(2, $this->giftCards->findDueForSending($now, 2));
    }

    private function card(string $code): GiftCard
    {
        return (new GiftCard($code))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Yann')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi, Camille.');
    }

    private function save(GiftCard $card): void
    {
        $this->entityManager->persist($card);
        $this->entityManager->flush();
    }
}
