<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Repository\GiftCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le tunnel de bout en bout, sans JavaScript : c'est le parcours de référence,
 * Stimulus ne fait qu'ajouter du confort par-dessus.
 *
 * Le schéma est recréé à chaque test, comme dans GiftCardRepositoryTest.
 */
final class CreateControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);

        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testStartsAtTheFirstStep(): void
    {
        $this->client->request('GET', '/creer');

        self::assertResponseRedirects('/creer/theme', 303);
    }

    public function testTheFirstStepShowsTheStepperAndTheThreeThemes(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('ol li[aria-current="step"]');
        self::assertCount(3, $crawler->filter('input[name="theme_step[theme]"]'));
    }

    public function testCannotSkipAStepThroughTheUrl(): void
    {
        $this->client->request('GET', '/creer/destinataire');

        self::assertResponseRedirects('/creer/theme', 303);
    }

    public function testAThemeMustBeChosen(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        $this->client->submit($crawler->selectButton('Continuer')->form());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'Choisissez un thème.');
    }

    public function testCreatesACardForImmediateSending(): void
    {
        $this->completeFirstThreeSteps();

        $crawler = $this->client->request('GET', '/creer/apercu');
        self::assertSame(0, $this->cardCount(), 'Rien en base avant la dernière étape.');

        $this->client->submit($crawler->selectButton('Envoyer la carte')->form());

        $card = $this->onlyCard();
        self::assertResponseRedirects('/creer/confirmation/'.$card->getCode(), 303);
        self::assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $card->getCode());
        self::assertSame(Theme::Noel, $card->getTheme());
        self::assertSame(50, $card->getAmount());
        self::assertSame('Camille', $card->getRecipientFirstName());
        self::assertSame(Tone::Chaleureux, $card->getTone());
        self::assertSame('Pour toi, Camille, avec toute mon affection.', $card->getMessage());
        self::assertSame(CardStatus::Draft, $card->getStatus());

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Votre carte est prête');

        // Le brouillon est vidé : une nouvelle carte repart de zéro.
        $this->client->request('GET', '/creer');
        self::assertResponseRedirects('/creer/theme', 303);
    }

    public function testSchedulesACardInTheFuture(): void
    {
        $this->completeFirstThreeSteps();
        $tomorrow = new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Paris'));

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Envoyer la carte')->form(), [
            'message_step[sendMode]' => 'later',
            'message_step[sendDate]' => $tomorrow->format('Y-m-d'),
            'message_step[sendTime]' => '08:00',
        ]);

        $card = $this->onlyCard();
        self::assertSame(CardStatus::Scheduled, $card->getStatus());
        self::assertEquals($tomorrow->setTime(8, 0), $card->getSendAt(), '8 h, heure de Paris.');

        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Votre carte est programmée');
    }

    public function testRefusesASendingDateInThePast(): void
    {
        $this->completeFirstThreeSteps();
        $yesterday = new \DateTimeImmutable('yesterday', new \DateTimeZone('Europe/Paris'));

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Envoyer la carte')->form(), [
            'message_step[sendMode]' => 'later',
            'message_step[sendDate]' => $yesterday->format('Y-m-d'),
            'message_step[sendTime]' => '08:00',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'La date d\'envoi doit être dans le futur.');
        self::assertSame(0, $this->cardCount());
    }

    public function testSchedulingNeedsADateAndATime(): void
    {
        $this->completeFirstThreeSteps();

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Envoyer la carte')->form(), [
            'message_step[sendMode]' => 'later',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Indiquez la date et l\'heure de l\'envoi.');
    }

    public function testAcceptsAFreeAmountWithinBounds(): void
    {
        $this->submitTheme('classique');

        $crawler = $this->client->request('GET', '/creer/montant');
        $this->client->submit($crawler->selectButton('Continuer')->form(), ['amount_step[customAmount]' => '75']);

        self::assertResponseRedirects('/creer/destinataire', 303);
    }

    public function testRefusesAFreeAmountAboveTheLimit(): void
    {
        $this->submitTheme('classique');

        $crawler = $this->client->request('GET', '/creer/montant');
        $this->client->submit($crawler->selectButton('Continuer')->form(), ['amount_step[customAmount]' => '600']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le montant doit être compris entre 10 et 500 euros.');
    }

    public function testShowsAnErrorSummaryForAnInvalidRecipient(): void
    {
        $this->submitTheme('classique');
        $this->submitAmount('50');

        $crawler = $this->client->request('GET', '/creer/destinataire');
        $this->client->submit($crawler->selectButton('Générer l\'aperçu')->form(), [
            'recipient_step[recipientFirstName]' => '',
            'recipient_step[recipientEmail]' => 'camille@exemple',
            'recipient_step[senderName]' => 'Julien',
            'recipient_step[tone]' => 'chaleureux',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', '2 points à corriger');
        self::assertSelectorExists('[role="alert"] a[href="#recipient_step_recipientFirstName"]');
        self::assertSelectorExists('#recipient_step_recipientEmail[aria-invalid="true"]');
    }

    public function testEditingAnEarlierStepLeadsBackToWhereWeWere(): void
    {
        $this->submitTheme('classique');
        $this->submitAmount('50');

        // Depuis l'étape 3, « Modifier » le thème puis le valider ramène à l'étape 3.
        $this->submitTheme('anniversaire');

        self::assertResponseRedirects('/creer/destinataire', 303);
    }

    public function testCompletedStepsCanBeEdited(): void
    {
        $this->submitTheme('classique');
        $this->submitAmount('50');

        $crawler = $this->client->request('GET', '/creer/destinataire');

        self::assertCount(2, $crawler->filter('ol a[href="/creer/theme"], ol a[href="/creer/montant"]')->reduce(
            static fn ($link): bool => str_contains($link->text(), 'Modifier'),
        ));
    }

    public function testUnknownConfirmationIsNotFound(): void
    {
        $this->client->request('GET', '/creer/confirmation/ABCDEFGHJKMN');

        self::assertResponseStatusCodeSame(404);
    }

    private function completeFirstThreeSteps(): void
    {
        $this->submitTheme('noel');
        $this->submitAmount('50');

        $crawler = $this->client->request('GET', '/creer/destinataire');
        $this->client->submit($crawler->selectButton('Générer l\'aperçu')->form(), [
            'recipient_step[recipientFirstName]' => 'Camille',
            'recipient_step[recipientEmail]' => 'camille@exemple.fr',
            'recipient_step[senderName]' => 'Julien',
            'recipient_step[tone]' => 'chaleureux',
        ]);
        self::assertResponseRedirects('/creer/apercu', 303);
    }

    private function submitTheme(string $theme): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        $this->client->submit($crawler->selectButton('Continuer')->form(), ['theme_step[theme]' => $theme]);
    }

    private function submitAmount(string $amount): void
    {
        $crawler = $this->client->request('GET', '/creer/montant');
        $this->client->submit($crawler->selectButton('Continuer')->form(), ['amount_step[preset]' => $amount]);
        self::assertResponseRedirects('/creer/destinataire', 303);
    }

    private function cardCount(): int
    {
        return static::getContainer()->get(GiftCardRepository::class)->count([]);
    }

    private function onlyCard(): GiftCard
    {
        $cards = static::getContainer()->get(GiftCardRepository::class)->findAll();
        self::assertCount(1, $cards);

        return $cards[0];
    }
}
