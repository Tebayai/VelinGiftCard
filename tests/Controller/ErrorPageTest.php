<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les pages d'erreur du site. En debug, Symfony affiche sa propre page d'exception :
 * sans `['debug' => false]`, ces gabarits ne seraient jamais rendus, et une faute
 * dedans ne se verrait qu'en production, le jour où ils servent.
 */
final class ErrorPageTest extends WebTestCase
{
    public function testTheNotFoundPageKeepsTheBrandTone(): void
    {
        $client = static::createClient(['debug' => false]);
        $crawler = $client->request('GET', '/une-adresse-qui-n-existe-pas');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Cette carte est introuvable');
        self::assertSame('noindex', $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertCount(1, $crawler->filter('a[href="/"]:contains("Retour à l\'accueil")'));
    }

    /**
     * Tout code sans gabarit dédié tombe sur `error.html.twig`. Une requête POST sur
     * l'accueil, qui n'accepte que GET, donne un 405 : c'est le moyen le plus simple
     * de voir cette page de bout en bout, sans provoquer de vraie panne.
     */
    public function testAnyOtherErrorFallsBackToTheGenericPage(): void
    {
        $client = static::createClient(['debug' => false]);
        $crawler = $client->request('POST', '/');

        self::assertResponseStatusCodeSame(405);
        self::assertSelectorTextContains('h1', 'Cette page n\'a pas pu s\'afficher');
        self::assertStringContainsString('405', $crawler->filter('main p')->first()->text());
        self::assertSame('noindex', $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertCount(1, $crawler->filter('a[href="/"]:contains("Retour à l\'accueil")'));
    }

    /** Ni classe, ni trace, ni message d'exception : une page d'erreur ne raconte rien. */
    public function testTheGenericPageLeaksNothing(): void
    {
        $client = static::createClient(['debug' => false]);
        $client->request('POST', '/');

        $html = (string) $client->getResponse()->getContent();
        // « vendor/ » est exclu de la liste : l'importmap du gabarit de base y renvoie
        // légitimement, pour le chargeur Stimulus.
        foreach (['Exception', 'Symfony\\', 'Stack trace', '/src/'] as $leak) {
            self::assertStringNotContainsString($leak, $html, \sprintf('« %s » n\'a rien à faire ici.', $leak));
        }
    }
}
