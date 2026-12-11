<?php

declare(strict_types=1);

namespace App\Tests\Validator;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Les contraintes de GiftCard, groupe par groupe.
 *
 * On ne valide jamais le groupe Default ici : il contient UniqueEntity, qui interroge
 * la base. Le tunnel valide étape par étape, c'est donc bien ce comportement-là qu'on
 * vérifie — et ces tests restent utilisables sans base de données.
 */
final class GiftCardValidationTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->validator = self::getContainer()->get(ValidatorInterface::class);
    }

    /**
     * Le point important des groupes : à l'étape 2, une carte sans destinataire ni
     * message ne doit afficher aucune erreur. Sinon l'utilisateur verrait au deuxième
     * écran des reproches sur des champs qu'on ne lui a pas encore montrés.
     */
    public function testEachStepOnlyChecksItsOwnFields(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setAmount(50);

        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_AMOUNT]));
        self::assertCount(1, $this->validator->validate($card, null, [GiftCard::STEP_THEME]));
    }

    public function testThemeAndToneAreRequired(): void
    {
        $card = new GiftCard('K7M2QX9TPA4B');

        self::assertSame('theme', $this->firstPath($this->validator->validate($card, null, [GiftCard::STEP_THEME])));

        $card->setTheme(Theme::Noel);
        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_THEME]));
    }

    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function amountProvider(): iterable
    {
        yield 'sous le minimum' => [9, false];
        yield 'minimum accepté' => [GiftCard::MIN_AMOUNT, true];
        yield 'montant courant' => [50, true];
        yield 'maximum accepté' => [GiftCard::MAX_AMOUNT, true];
        yield 'au-dessus du maximum' => [501, false];
        yield 'montant négatif' => [-50, false];
    }

    #[DataProvider('amountProvider')]
    public function testAmountBounds(int $amount, bool $valid): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setAmount($amount);

        $violations = $this->validator->validate($card, null, [GiftCard::STEP_AMOUNT]);

        self::assertSame($valid, 0 === \count($violations));
    }

    public function testRecipientEmailMustBeAnAddress(): void
    {
        $card = $this->recipientStep()->setRecipientEmail('camille@exemple');

        self::assertSame('recipientEmail', $this->firstPath(
            $this->validator->validate($card, null, [GiftCard::STEP_RECIPIENT]),
        ));
    }

    public function testCompleteRecipientStepPasses(): void
    {
        self::assertCount(0, $this->validator->validate($this->recipientStep(), null, [GiftCard::STEP_RECIPIENT]));
    }

    public function testExtraDetailIsOptional(): void
    {
        $card = $this->recipientStep()->setExtraDetail(null);

        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_RECIPIENT]));
    }

    public function testMessageIsCappedAtTheCardLayoutLimit(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setMessage(str_repeat('a', GiftCard::MAX_MESSAGE_LENGTH));
        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]));

        $card->setMessage(str_repeat('a', GiftCard::MAX_MESSAGE_LENGTH + 1));
        self::assertSame('message', $this->firstPath(
            $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]),
        ));
    }

    public function testEmptyMessageIsRejected(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setMessage('   ');

        self::assertSame('message', $this->firstPath(
            $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]),
        ));
    }

    public function testScheduledCardNeedsADate(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setMessage('Joyeux Noël.');
        // scheduleFor() exige une date : on force l'incohérence que la règle doit attraper.
        $reflection = new \ReflectionProperty(GiftCard::class, 'status');
        $reflection->setValue($card, CardStatus::Scheduled);

        self::assertSame('sendAt', $this->firstPath(
            $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]),
        ));
    }

    public function testScheduledDateMustBeInTheFuture(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))
            ->setMessage('Joyeux Noël.')
            ->scheduleFor(new \DateTimeImmutable('-1 minute'));

        self::assertSame('sendAt', $this->firstPath(
            $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]),
        ));
    }

    public function testScheduledCardWithAFutureDatePasses(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))
            ->setMessage('Joyeux Noël.')
            ->scheduleFor(new \DateTimeImmutable('+1 day'));

        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]));
    }

    /**
     * Une carte envoyée tout de suite n'a pas de date : la règle ne doit pas s'y appliquer.
     */
    public function testImmediateCardNeedsNoDate(): void
    {
        $card = (new GiftCard('K7M2QX9TPA4B'))->setMessage('Joyeux Noël.');

        self::assertCount(0, $this->validator->validate($card, null, [GiftCard::STEP_MESSAGE]));
    }

    private function recipientStep(): GiftCard
    {
        return (new GiftCard('K7M2QX9TPA4B'))
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Yann')
            ->setTone(Tone::Chaleureux)
            ->setExtraDetail('Notre voyage à Lisbonne.');
    }

    private function firstPath(ConstraintViolationListInterface $violations): ?string
    {
        self::assertGreaterThan(0, \count($violations), 'Aucune violation : la contrainte n\'a pas joué.');

        return $violations->get(0)->getPropertyPath();
    }
}
