<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testHomePageRespondsInFrench(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame('fr', $crawler->filter('html')->attr('lang'));
        self::assertSelectorTextContains('h1', 'Une attention qui se garde');
    }

    /**
     * Le wireframe S0 tient en une règle : une promesse, une seule action possible.
     * Un second bouton dans le contenu, et la page ne dit plus quoi faire.
     */
    public function testThereIsExactlyOneCallToAction(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $actions = $crawler->filter('main a[href="/creer"], main button');
        self::assertCount(1, $actions, 'L\'accueil n\'a qu\'une action.');
        self::assertStringContainsString('Créer une carte', $actions->text());
    }

    /** La carte en démonstration est l'argument de vente : sans elle, la page ne dit rien. */
    public function testTheDemonstrationCardIsShown(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $card = $crawler->filter('main article');
        self::assertCount(1, $card, 'Une seule carte en démonstration.');
        self::assertCount(1, $card->filter('[data-motif="classique"]'));
        self::assertStringContainsString('50', $card->text());
    }

    public function testTheHomePageIsIndexableAndShareable(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertCount(0, $crawler->filter('meta[name="robots"]'), 'L\'accueil s\'indexe.');
        self::assertSame(
            'http://localhost/',
            $crawler->filter('link[rel="canonical"]')->attr('href'),
        );
        self::assertStringContainsString(
            'og-image.png',
            (string) $crawler->filter('meta[property="og:image"]')->attr('content'),
        );
        self::assertStringContainsString(
            'Une attention qui se garde',
            (string) $crawler->filter('meta[property="og:title"]')->attr('content'),
        );
    }

    /** Fichiers servis tels quels : une faute de nom ne se verrait qu'en production. */
    public function testTheStaticBrandFilesAreServed(): void
    {
        foreach (['robots.txt', 'favicon.svg', 'favicon-32.png', 'apple-touch-icon.png', 'og-image.png'] as $file) {
            self::assertFileExists(
                \dirname(__DIR__, 2).'/public/'.$file,
                \sprintf('« %s » est référencé par le gabarit de base.', $file),
            );
        }
    }
}
