<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les deux pages de texte liées depuis le pied de page.
 *
 * Elles portent des engagements — ce que le site enregistre, ce qui part vers l'IA, ce
 * qui est accessible et ce qui ne l'est pas. Les tests tiennent ces phrases-là : une page
 * qui promet ce que le code ne fait pas est pire qu'une page absente.
 */
final class StaticPageControllerTest extends WebTestCase
{
    public function testTheAboutPageExplainsWhatIsFictional(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/a-propos');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'À propos de Vélin');

        $text = $crawler->filter('main')->text();
        self::assertStringContainsString('marque inventée', $text);
        self::assertStringContainsString('Aucun paiement n\'est demandé', $text);
        self::assertStringContainsString('Il n\'y en a pas', $text, 'Pas de compte.');
    }

    /** La page dit ce qui part vers l'API, et la spec §3 dit ce qui ne doit pas en partir. */
    public function testTheAboutPageNamesExactlyWhatIsSentToTheModel(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/a-propos');

        $text = $crawler->filter('main')->text();
        self::assertStringContainsString('prénom du destinataire', $text);
        self::assertStringContainsString('ton choisi', $text);
        self::assertStringContainsString('détail facultatif', $text);
        self::assertStringContainsString(
            'Jamais l\'adresse e-mail, jamais votre nom, jamais le montant',
            $text,
        );
    }

    public function testTheAccessibilityPageDeclaresPartialConformance(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/accessibilite');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Accessibilité');

        $text = $crawler->filter('main')->text();
        self::assertStringContainsString('WCAG 2.1', $text);
        self::assertStringContainsString('partiellement conforme', $text);
    }

    /** Une déclaration qui tait ses manques est fausse. Celles-ci doivent y rester. */
    public function testTheAccessibilityPageNamesItsOwnGaps(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/accessibilite');

        $text = $crawler->filter('main')->text();
        self::assertStringContainsString('PDF', $text);
        self::assertStringContainsString('lecteur d\'écran', $text);
        self::assertSelectorExists('main a[href*="/issues"]', 'Une voie de signalement.');
    }

    /** Avec l'accueil, ce sont les seules pages du site à s'indexer. */
    public function testBothPagesAreIndexable(): void
    {
        $client = static::createClient();

        foreach (['/a-propos', '/accessibilite'] as $url) {
            $crawler = $client->request('GET', $url);

            self::assertCount(0, $crawler->filter('meta[name="robots"]'), $url.' : aucun noindex.');
            self::assertNotSame(
                '',
                (string) $crawler->filter('meta[name="description"]')->attr('content'),
                $url.' : une description propre.',
            );
            self::assertStringContainsString(
                $url,
                (string) $crawler->filter('link[rel="canonical"]')->attr('href'),
                $url.' : canonical sur elle-même.',
            );
        }
    }
}
