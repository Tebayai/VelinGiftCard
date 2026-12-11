<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\DataFixtures\GiftCardFixtures;
use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Service\CodeGenerator;
use Doctrine\Persistence\ObjectManager;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Les fixtures servent à développer les étapes 4 et 5 : si elles contiennent une carte
 * invalide ou un code mal formé, on cherche le bug dans le mauvais endroit. Ce test les
 * fabrique sans base de données, en interceptant les appels à persist().
 */
final class GiftCardFixturesTest extends KernelTestCase
{
    /** @var GiftCard[] */
    private array $cards = [];

    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->validator = self::getContainer()->get(ValidatorInterface::class);

        $manager = $this->createStub(ObjectManager::class);
        $manager->method('persist')->willReturnCallback(function (object $entity): void {
            self::assertInstanceOf(GiftCard::class, $entity);
            $this->cards[] = $entity;
        });

        (new GiftCardFixtures())->load($manager);
    }

    public function testEveryCardPassesAllFourSteps(): void
    {
        foreach ($this->cards as $card) {
            $violations = $this->validator->validate($card, null, [
                GiftCard::STEP_THEME,
                GiftCard::STEP_AMOUNT,
                GiftCard::STEP_RECIPIENT,
                GiftCard::STEP_MESSAGE,
            ]);

            self::assertCount(0, $violations, \sprintf(
                'La carte %s est invalide : %s',
                $card->getCode(),
                $violations->count() > 0 ? $violations->get(0)->getPropertyPath().' — '.$violations->get(0)->getMessage() : '',
            ));
        }
    }

    public function testCodesAreUniqueAndRespectTheGeneratorFormat(): void
    {
        $codes = array_map(static fn (GiftCard $card): string => $card->getCode(), $this->cards);

        self::assertSame($codes, array_unique($codes), 'Deux fixtures partagent le même code.');

        foreach ($codes as $code) {
            self::assertMatchesRegularExpression(
                '/^['.CodeGenerator::ALPHABET.']{'.CodeGenerator::LENGTH.'}$/',
                $code,
                \sprintf('Le code %s n\'est pas un code que CodeGenerator pourrait produire.', $code),
            );
        }
    }

    public function testCoversEveryThemeAndEveryStatus(): void
    {
        $themes = array_map(static fn (GiftCard $card): ?Theme => $card->getTheme(), $this->cards);
        $statuses = array_map(static fn (GiftCard $card): CardStatus => $card->getStatus(), $this->cards);

        foreach (Theme::cases() as $theme) {
            self::assertContains($theme, $themes, \sprintf('Aucune carte de démonstration en thème « %s ».', $theme->value));
        }

        foreach (CardStatus::cases() as $status) {
            self::assertContains($status, $statuses, \sprintf('Aucune carte de démonstration au statut « %s ».', $status->value));
        }
    }

    /**
     * Une fixture programmée dans le passé serait envoyée dès le premier passage du
     * Scheduler, ce qui n'est pas le but : on veut pouvoir observer l'attente.
     */
    public function testScheduledFixturesAreStillInTheFuture(): void
    {
        $now = new \DateTimeImmutable();

        foreach ($this->cards as $card) {
            if ($card->isScheduled()) {
                self::assertGreaterThan($now, $card->getSendAt(), \sprintf(
                    'La carte %s est programmée dans le passé.',
                    $card->getCode(),
                ));
            }
        }
    }

    public function testSentFixturesCarryTheirSendingDate(): void
    {
        foreach ($this->cards as $card) {
            if ($card->isSent()) {
                self::assertNotNull($card->getSentAt());
                self::assertGreaterThanOrEqual($card->getCreatedAt(), $card->getSentAt());
            }
        }
    }
}
