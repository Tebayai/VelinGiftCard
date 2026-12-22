<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Enum\TunnelStep;
use App\Service\CardDraft;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Le brouillon vit en session : on lui donne une session en mémoire et le vrai
 * validateur, pour que « étape terminée » ait le même sens que dans le tunnel.
 */
final class CardDraftTest extends KernelTestCase
{
    private CardDraft $draft;

    protected function setUp(): void
    {
        self::bootKernel();

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $this->draft = new CardDraft($requestStack, self::getContainer()->get(ValidatorInterface::class));
    }

    public function testAnEmptyDraftStartsAtTheFirstStep(): void
    {
        self::assertSame([], $this->draft->completedSteps());
        self::assertSame(TunnelStep::Theme, $this->draft->firstIncompleteStep());
        self::assertTrue($this->draft->isReachable(TunnelStep::Theme));
        self::assertFalse($this->draft->isReachable(TunnelStep::Amount));
    }

    public function testKeepsWhatWasSavedAcrossRequests(): void
    {
        $sendAt = new \DateTimeImmutable('2030-12-24 08:00', new \DateTimeZone('Europe/Paris'));

        $card = $this->draft->card()
            ->setTheme(Theme::Noel)
            ->setAmount(75)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Complice)
            ->setExtraDetail('Nos vacances à Biarritz')
            ->setMessage('Joyeux Noël, Camille.')
            ->scheduleFor($sendAt);
        $this->draft->save($card);

        $reloaded = $this->draft->card();

        self::assertSame(Theme::Noel, $reloaded->getTheme());
        self::assertSame(75, $reloaded->getAmount());
        self::assertSame('Camille', $reloaded->getRecipientFirstName());
        self::assertSame('camille@exemple.fr', $reloaded->getRecipientEmail());
        self::assertSame('Julien', $reloaded->getSenderName());
        self::assertSame(Tone::Complice, $reloaded->getTone());
        self::assertSame('Nos vacances à Biarritz', $reloaded->getExtraDetail());
        self::assertSame('Joyeux Noël, Camille.', $reloaded->getMessage());
        self::assertSame(CardStatus::Scheduled, $reloaded->getStatus());
        self::assertEquals($sendAt, $reloaded->getSendAt(), 'Le même instant, relu depuis la session.');
    }

    public function testCanOnlyGoForwardOnceThePreviousStepsAreDone(): void
    {
        $this->draft->save($this->draft->card()->setTheme(Theme::Classique)->setAmount(50));

        self::assertSame([TunnelStep::Theme, TunnelStep::Amount], $this->draft->completedSteps());
        self::assertSame(TunnelStep::Recipient, $this->draft->firstIncompleteStep());
        self::assertTrue($this->draft->isReachable(TunnelStep::Theme), 'On peut revenir en arrière.');
        self::assertTrue($this->draft->isReachable(TunnelStep::Recipient));
        self::assertFalse($this->draft->isReachable(TunnelStep::Message), 'On ne saute pas une étape.');
    }

    public function testAnInvalidValueKeepsItsStepIncomplete(): void
    {
        $this->draft->save($this->draft->card()->setTheme(Theme::Classique)->setAmount(600));

        self::assertSame(TunnelStep::Amount, $this->draft->firstIncompleteStep());
    }

    public function testTheRealCodeIsOnlyGivenWhenAsked(): void
    {
        self::assertSame('', $this->draft->card()->getCode());
        self::assertSame('K7M2QX9TPA4B', $this->draft->card('K7M2QX9TPA4B')->getCode());
    }

    public function testClearForgetsEverything(): void
    {
        $this->draft->save($this->draft->card()->setTheme(Theme::Classique));
        $this->draft->countRegeneration();
        $this->draft->clear();

        self::assertNull($this->draft->card()->getTheme());
        self::assertSame(TunnelStep::Theme, $this->draft->firstIncompleteStep());
        self::assertSame(0, $this->draft->regenerations(), 'Une carte neuve repart avec son quota.');
    }

    /** Chaque régénération est un appel payant : le brouillon les compte et les plafonne. */
    public function testCountsAndCapsRegenerations(): void
    {
        self::assertSame(0, $this->draft->regenerations());
        self::assertTrue($this->draft->canRegenerate());

        for ($i = 0; $i < CardDraft::MAX_REGENERATIONS; ++$i) {
            self::assertTrue($this->draft->canRegenerate());
            $this->draft->countRegeneration();
        }

        self::assertSame(CardDraft::MAX_REGENERATIONS, $this->draft->regenerations());
        self::assertFalse($this->draft->canRegenerate());
    }
}
