<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Service\CardMailer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Symfony\Component\Mime\Email;

/**
 * L'e-mail du destinataire (wireframe E1).
 *
 * Le transport est `null://null` en test (.env.test) : rien ne sort, mais le message
 * est construit et rendu pour de bon, c'est lui qu'on inspecte.
 */
final class CardMailerTest extends KernelTestCase
{
    use MailerAssertionsTrait;

    private const string CODE = 'K7M2QX9TPA4B';

    private EntityManagerInterface $entityManager;
    private CardMailer $mailer;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->mailer = $container->get(CardMailer::class);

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

    public function testTheCardLeavesForItsRecipient(): void
    {
        $this->mailer->send($this->saveCard());

        $email = $this->sentEmail();
        self::assertSame('camille@exemple.fr', $email->getTo()[0]->getAddress());
        self::assertSame('bonjour@velin.test', $email->getFrom()[0]->getAddress());
        self::assertSame('Vélin', $email->getFrom()[0]->getName());
        self::assertSame('Une attention de la part de Julien', $email->getSubject());
    }

    /**
     * Le lien est fabriqué hors requête HTTP, dans le worker : sans DEFAULT_URI, il
     * pointerait vers « http://localhost », et personne ne s'en apercevrait en local.
     */
    public function testTheLinkIsAbsoluteAndRepeatedInClear(): void
    {
        $this->mailer->send($this->saveCard());

        $email = $this->sentEmail();
        $url = 'http://localhost:8000/carte/'.self::CODE;

        self::assertStringContainsString('href="'.$url.'"', (string) $email->getHtmlBody());
        self::assertStringContainsString($url, (string) $email->getTextBody());
    }

    public function testTheEmailAnnouncesWithoutSpoiling(): void
    {
        $this->mailer->send($this->saveCard());

        $email = $this->sentEmail();
        foreach ([$email->getHtmlBody(), $email->getTextBody()] as $body) {
            self::assertStringNotContainsString('Pour toi, Camille', (string) $body, 'Le message reste la surprise.');
            self::assertStringNotContainsString('50 €', (string) $body, 'Le montant non plus.');
        }
    }

    public function testBothPartsSayThatTheAmountIsFictional(): void
    {
        $this->mailer->send($this->saveCard());

        $email = $this->sentEmail();
        self::assertStringContainsString('Montant fictif', (string) $email->getHtmlBody());
        self::assertStringContainsString('Montant fictif', (string) $email->getTextBody());
    }

    public function testTheMotifTravelsWithTheEmailAndIsDescribed(): void
    {
        $this->mailer->send($this->saveCard(Theme::Noel));

        $email = $this->sentEmail();
        $attachments = $email->getAttachments();

        self::assertCount(1, $attachments);
        self::assertSame('image/png', $attachments[0]->getMediaType().'/'.$attachments[0]->getMediaSubtype());
        self::assertStringContainsString('cid:'.CardMailer::MOTIF_CID, (string) $email->getHtmlBody());
        self::assertStringContainsString('alt="Sapin au trait, étoile au sommet"', (string) $email->getHtmlBody());
    }

    public function testTheThreeThemesHaveTheirImage(): void
    {
        foreach (Theme::cases() as $theme) {
            self::assertFileExists($this->mailer->motifPath($theme), $theme->value.' : PNG manquant pour l\'e-mail.');
        }
    }

    /** Le prénom et la signature sont saisis par l'utilisateur : contenu non fiable. */
    public function testUserTextIsEscapedInTheHtml(): void
    {
        $card = $this->saveCard();
        $card->setSenderName('<script>alert(1)</script>');

        $this->mailer->send($card);

        $html = (string) $this->sentEmail()->getHtmlBody();
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testTheCardIsMarkedSent(): void
    {
        $card = $this->saveCard();
        $card->scheduleFor(new \DateTimeImmutable('-1 minute'));

        $this->mailer->send($card);

        self::assertSame(CardStatus::Sent, $card->getStatus());
        self::assertNotNull($card->getSentAt());

        // Écrit en base, pas seulement en mémoire : le worker s'arrête juste après.
        $this->entityManager->clear();
        $reloaded = $this->entityManager->getRepository(GiftCard::class)->findOneBy(['code' => self::CODE]);
        self::assertSame(CardStatus::Sent, $reloaded?->getStatus());
    }

    public function testAnIncompleteCardIsNotSent(): void
    {
        $card = new GiftCard(self::CODE);

        $this->expectException(\LogicException::class);

        $this->mailer->send($card);
    }

    private function saveCard(Theme $theme = Theme::Noel): GiftCard
    {
        $card = (new GiftCard(self::CODE))
            ->setTheme($theme)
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

    private function sentEmail(): Email
    {
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        return $email;
    }
}
