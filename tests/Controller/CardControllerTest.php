<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La page publique du destinataire (wireframes R1 et R2).
 *
 * Le schéma est recréé à chaque test, comme dans CreateControllerTest.
 */
final class CardControllerTest extends WebTestCase
{
    private const string MESSAGE = 'Pour toi, Camille, avec toute mon affection.';

    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetSchema();
    }

    public function testAKnownCardArrivesClosed(): void
    {
        $card = $this->saveCard();

        $crawler = $this->client->request('GET', '/carte/'.$card->getCode());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Une attention de la part de Julien');
        self::assertSelectorTextContains('body', 'Pour Camille');
        self::assertCount(1, $crawler->filter('a:contains("Ouvrir ma carte")'));

        // Le message est la surprise : il n'est pas dans la page tant qu'elle est fermée.
        self::assertSelectorTextNotContains('body', self::MESSAGE);
    }

    public function testTheOpenCardShowsTheMessageTheAmountAndTheSender(): void
    {
        $card = $this->saveCard();

        $this->client->request('GET', '/carte/'.$card->getCode().'?ouverte=1');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('article', self::MESSAGE);
        self::assertSelectorTextContains('article', '50');
        self::assertSelectorTextContains('article', 'De la part de Julien');
    }

    public function testTheOpeningLinkLeadsToTheOpenCard(): void
    {
        $card = $this->saveCard();

        $crawler = $this->client->request('GET', '/carte/'.$card->getCode());
        $this->client->click($crawler->selectLink('Ouvrir ma carte')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('article', self::MESSAGE);
    }

    public function testTheThemeDecidesTheMotif(): void
    {
        $card = $this->saveCard(Theme::Noel);

        $crawler = $this->client->request('GET', '/carte/'.$card->getCode().'?ouverte=1');

        // Un seul motif sur la page publique : celui du thème, sans les deux autres.
        self::assertCount(1, $crawler->filter('[data-motif]'));
        self::assertCount(1, $crawler->filter('[data-motif="noel"]'));
    }

    public function testTheMotifIsHiddenFromScreenReadersAndStaysVisibleAtRest(): void
    {
        $card = $this->saveCard();

        $crawler = $this->client->request('GET', '/carte/'.$card->getCode().'?ouverte=1');

        self::assertCount(1, $crawler->filter('article svg[aria-hidden="true"]'));

        // La règle de la charte : rien d'invisible quand l'animation est coupée.
        $drawn = $crawler->filter('article svg .animate-draw');
        self::assertGreaterThan(0, $drawn->count());
        foreach ($drawn as $node) {
            self::assertInstanceOf(\DOMElement::class, $node);
            self::assertStringContainsString(
                'motion-reduce:animate-none',
                $node->getAttribute('class'),
                'Un tracé animé sans garde-fou disparaîtrait en mouvement réduit.',
            );
            self::assertSame('1', $node->getAttribute('pathLength'), 'Sans pathLength, .trace est faux.');
        }
    }

    public function testThePublicPageNeverExposesTheRecipientEmail(): void
    {
        $card = $this->saveCard();

        foreach (['', '?ouverte=1'] as $suffix) {
            $this->client->request('GET', '/carte/'.$card->getCode().$suffix);
            self::assertStringNotContainsString(
                'camille@example.com',
                (string) $this->client->getResponse()->getContent(),
            );
        }
    }

    public function testThePublicPageIsKeptOutOfSearchEngines(): void
    {
        $card = $this->saveCard();

        $crawler = $this->client->request('GET', '/carte/'.$card->getCode());

        self::assertSame('noindex, nofollow', $crawler->filter('meta[name="robots"]')->attr('content'));
    }

    public function testAScheduledCardIsReadableAllTheSame(): void
    {
        $card = $this->saveCard();
        $card->scheduleFor(new \DateTimeImmutable('+2 days'));
        $this->entityManager->flush();

        $this->client->request('GET', '/carte/'.$card->getCode().'?ouverte=1');

        // La page ne lit pas `status` : consulter sa carte n'est pas la recevoir.
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('article', self::MESSAGE);
    }

    public function testAnUnknownCodeIsNotFound(): void
    {
        $this->client->request('GET', '/carte/ZZZZZZZZZZZZ');

        self::assertResponseStatusCodeSame(404);
    }

    public function testAMalformedCodeIsNotFound(): void
    {
        // Le format est dans la route : aucune requête en base n'est faite.
        foreach (['abc', 'camille@example.com', 'ZZZZZZZZZZZZZ'] as $code) {
            $this->client->request('GET', '/carte/'.$code);
            self::assertResponseStatusCodeSame(404, \sprintf('« %s » devrait être introuvable.', $code));
        }
    }

    public function testTheNotFoundPageKeepsTheBrandTone(): void
    {
        // En debug, Symfony affiche sa page d'exception : il faut le couper pour voir
        // le gabarit error404.html.twig. Le noyau démarré par setUp() doit être arrêté
        // avant d'en demander un autre.
        self::ensureKernelShutdown();
        $this->client = static::createClient(['debug' => false]);
        $this->resetSchema();

        $this->client->request('GET', '/carte/ZZZZZZZZZZZZ');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Cette carte est introuvable');
        self::assertSelectorTextContains('body', 'Retour à l\'accueil');
    }

    private function resetSchema(): void
    {
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testThePdfIsDownloadableAndChangesNothing(): void
    {
        $card = $this->saveCard();

        $this->client->request('GET', '/carte/'.$card->getCode().'/pdf');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
        self::assertResponseHeaderSame(
            'Content-Disposition',
            'attachment; filename=velin-'.$card->getFormattedCode().'.pdf',
        );
        // Un PDF n'a pas de <meta name="robots"> : le noindex passe par l'en-tête.
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        self::assertStringStartsWith('%PDF-', (string) $this->client->getResponse()->getContent());

        // Prendre le PDF n'est pas recevoir la carte.
        self::assertSame(CardStatus::Draft, $card->getStatus());
        self::assertNull($card->getSentAt());
    }

    public function testThePdfOfAnUnknownCardIsNotFound(): void
    {
        $this->saveCard();

        foreach (['ZZZZZZZZZZZZ', 'abc'] as $code) {
            $this->client->request('GET', '/carte/'.$code.'/pdf');

            self::assertResponseStatusCodeSame(404, $code);
        }
    }

    private function saveCard(Theme $theme = Theme::Classique): GiftCard
    {
        $card = new GiftCard('K7M2QX9TPA4B');
        $card->setTheme($theme);
        $card->setAmount(50);
        $card->setRecipientFirstName('Camille');
        $card->setRecipientEmail('camille@example.com');
        $card->setSenderName('Julien');
        $card->setTone(Tone::Chaleureux);
        $card->setMessage(self::MESSAGE);

        $this->entityManager->persist($card);
        $this->entityManager->flush();

        return $card;
    }
}
