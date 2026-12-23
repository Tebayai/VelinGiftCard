<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Message\SendCardEmail;
use App\Repository\GiftCardRepository;
use App\Service\CardDraft;
use App\Service\FallbackMessage;
use App\Service\MessageGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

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

    /** Un brouillon en session et un code de carte : rien de tout cela ne s'indexe. */
    public function testTheTunnelAndItsConfirmationAreKeptOutOfIndexes(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        self::assertSame('noindex, nofollow', $crawler->filter('meta[name="robots"]')->attr('content'));

        $this->completeFirstThreeSteps();
        $apercu = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($apercu->selectButton('Télécharger le PDF')->form());
        $confirmation = $this->client->followRedirect();

        self::assertSame('noindex, nofollow', $confirmation->filter('meta[name="robots"]')->attr('content'));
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

        // Un envoi immédiat est un envoi programmé à l'instant même (décision D9) :
        // la base porte l'intention, le Scheduler rattraperait un message perdu.
        self::assertSame(CardStatus::Scheduled, $card->getStatus());
        self::assertTrue($card->isDue(), 'L\'heure d\'envoi est déjà passée.');
        self::assertCount(1, $this->queued(), 'Un seul message d\'envoi.');
        self::assertInstanceOf(SendCardEmail::class, $this->queued()[0]->getMessage());
        self::assertSame($card->getCode(), $this->queued()[0]->getMessage()->code);

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Votre carte part');
        self::assertSelectorTextContains('body', 'Camille la recevra dans quelques instants');
        self::assertSelectorExists('a[href="/carte/'.$card->getCode().'"]');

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

        // Rien en file : c'est le Scheduler qui la prendra, le jour venu.
        self::assertSame([], $this->queued());

        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Votre carte est programmée');
        self::assertSelectorTextContains('body', $tomorrow->format('d/m/Y').' à 08:00');
    }

    /**
     * Saisie en hiver pour une date d'été : la conversion traverse le changement
     * d'heure. Sans le fuseau de Paris posé des deux côtés, la carte partirait avec
     * une heure d'écart — et personne ne le verrait avant l'été.
     */
    public function testASummerDateKeepsItsParisHour(): void
    {
        $this->completeFirstThreeSteps();
        $paris = new \DateTimeZone('Europe/Paris');

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Envoyer la carte')->form(), [
            'message_step[sendMode]' => 'later',
            'message_step[sendDate]' => '2027-07-14',
            'message_step[sendTime]' => '08:00',
        ]);

        $card = $this->onlyCard();
        self::assertEquals(new \DateTimeImmutable('2027-07-14 08:00', $paris), $card->getSendAt());

        $this->client->followRedirect();
        self::assertSelectorTextContains('body', '14/07/2027 à 08:00');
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

    /**
     * Le second bouton de la dernière étape : repartir avec la carte sans l'envoyer.
     * C'est le seul chemin qui produit une carte « enregistrée, aucun envoi demandé »
     * (décision D10), et donc le seul emploi du statut `draft`.
     */
    public function testTakingThePdfSavesTheCardWithoutSendingIt(): void
    {
        $this->completeFirstThreeSteps();

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Télécharger le PDF')->form());

        $card = $this->onlyCard();
        self::assertSame(CardStatus::Draft, $card->getStatus());
        self::assertNull($card->getSendAt());
        self::assertSame([], $this->queued(), 'Aucun e-mail n\'est demandé.');

        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Votre carte est prête');
        self::assertSelectorExists('a[href="/carte/'.$card->getCode().'/pdf"]');
    }

    /** Une date déjà saisie n'est pas perdue parce qu'on a pris le PDF. */
    public function testTakingThePdfKeepsAScheduledSending(): void
    {
        $this->completeFirstThreeSteps();
        $tomorrow = new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Paris'));

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Télécharger le PDF')->form(), [
            'message_step[sendMode]' => 'later',
            'message_step[sendDate]' => $tomorrow->format('Y-m-d'),
            'message_step[sendTime]' => '08:00',
        ]);

        $card = $this->onlyCard();
        self::assertSame(CardStatus::Scheduled, $card->getStatus());
        self::assertEquals($tomorrow->setTime(8, 0), $card->getSendAt());
    }

    /**
     * Le worker peut être plus rapide que le clic : la page dit ce qui est vrai au
     * moment où elle est rendue, pas ce qui a été demandé.
     */
    public function testTheConfirmationSaysWhenTheCardHasAlreadyLeft(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $card = (new GiftCard('K7M2QX9TPA4B'))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Julien')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Pour toi, Camille, avec toute mon affection.');
        $card->markSent(new \DateTimeImmutable('2026-12-24 08:00:00', new \DateTimeZone('Europe/Paris')));
        $entityManager->persist($card);
        $entityManager->flush();

        $this->client->request('GET', '/creer/confirmation/K7M2QX9TPA4B');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Votre carte est partie');
        self::assertSelectorTextContains('body', 'Camille l\'a reçue à 08:00');
    }

    public function testUnknownConfirmationIsNotFound(): void
    {
        $this->client->request('GET', '/creer/confirmation/ABCDEFGHJKMN');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Sans clé d'API — c'est l'état de l'environnement de test — le message de repli
     * est écrit, et rien n'est annoncé : il n'y a pas eu d'échec.
     */
    public function testTheLastStepArrivesWithAMessageAlreadyWritten(): void
    {
        $this->completeFirstThreeSteps();
        $crawler = $this->client->request('GET', '/creer/apercu');

        self::assertResponseIsSuccessful();
        self::assertSame(
            (new FallbackMessage())->for(Tone::Chaleureux, 'Camille'),
            trim($crawler->filter('textarea')->text()),
        );
        self::assertSelectorNotExists('[role="alert"]');
        self::assertCount(1, $crawler->filter('button:contains("Régénérer le message")'));
    }

    /** « Régénérer » efface et redirige : c'est l'arrivée sur l'étape qui réécrit (D13). */
    public function testRegeneratingRedirectsAndKeepsTheChoicesAlreadyMade(): void
    {
        $this->completeFirstThreeSteps();
        $tomorrow = new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Paris'));

        $crawler = $this->client->request('GET', '/creer/apercu');
        $this->client->submit($crawler->selectButton('Régénérer le message')->form(), [
            'message_step[sendMode]' => 'later',
            'message_step[sendDate]' => $tomorrow->format('Y-m-d'),
            'message_step[sendTime]' => '08:00',
        ]);

        self::assertResponseRedirects('/creer/apercu', 303);
        self::assertSame(0, $this->cardCount(), 'Régénérer n\'enregistre rien.');

        $crawler = $this->client->followRedirect();
        self::assertSame($tomorrow->format('Y-m-d'), $crawler->filter('#message_step_sendDate')->attr('value'));
        self::assertNotSame('', trim($crawler->filter('textarea')->text()));
    }

    /** Chaque clic est un appel payant : le brouillon en plafonne le nombre. */
    public function testRegenerationIsCapped(): void
    {
        $this->completeFirstThreeSteps();

        for ($i = 0; $i < CardDraft::MAX_REGENERATIONS; ++$i) {
            $crawler = $this->client->request('GET', '/creer/apercu');
            $this->client->submit($crawler->selectButton('Régénérer le message')->form());
            self::assertResponseRedirects('/creer/apercu', 303);
        }

        $crawler = $this->client->request('GET', '/creer/apercu');
        self::assertCount(0, $crawler->filter('button:contains("Régénérer le message")'));
        self::assertSelectorTextContains('body', 'nombre de propositions');
    }

    /**
     * Appel tenté et raté : le repli est quand même écrit — personne devant une carte
     * vide — et l'alerte le dit, avec ses deux issues (décision D14).
     */
    public function testAFailedCallIsAnnouncedAndStillLeavesAUsableMessage(): void
    {
        // Avant la première requête : le contrôleur reçoit le service à chaque étape,
        // et le conteneur de test refuse de remplacer un service déjà instancié.
        $this->useFailingGenerator();
        $this->completeFirstThreeSteps();

        $crawler = $this->client->request('GET', '/creer/apercu');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[role="alert"]', 'Le message n\'a pas pu être rédigé');
        self::assertNotSame('', trim($crawler->filter('textarea')->text()));
        self::assertCount(1, $crawler->filter('a:contains("Écrire mon message")'));
        self::assertCount(1, $crawler->filter('button:contains("Régénérer le message")'));
    }

    /** Un vrai générateur, avec une clé et un client qui tombe : aucun appel réseau. */
    private function useFailingGenerator(): void
    {
        // Sans cela, le navigateur de test redémarre le noyau à chaque requête et
        // reconstruit un conteneur neuf, où le service remplacé a disparu.
        $this->client->disableReboot();

        static::getContainer()->set(MessageGenerator::class, new MessageGenerator(
            new MockHttpClient(new MockResponse('', ['error' => new \RuntimeException('réseau coupé')])),
            new FallbackMessage(),
            new NullLogger(),
            'cle-de-test',
            'https://api.anthropic.test/v1/messages',
            'claude-haiku-5-5',
        ));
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

    /** @return list<\Symfony\Component\Messenger\Envelope> */
    private function queued(): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);

        /** @var list<\Symfony\Component\Messenger\Envelope> $sent */
        $sent = $transport->getSent();

        return $sent;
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
