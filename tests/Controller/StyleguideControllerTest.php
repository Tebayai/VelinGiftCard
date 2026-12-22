<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * La page de styleguide instancie tous les composants dans tous leurs états.
 * Si l'un d'eux casse, ce test tombe avant qu'une page du parcours ne casse.
 */
final class StyleguideControllerTest extends WebTestCase
{
    public function testEveryComponentRenders(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/_styleguide');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Styleguide');

        // Un exemplaire au moins de chaque composant.
        self::assertGreaterThan(0, $crawler->filter('[role="alert"]')->count(), 'Alert');
        self::assertGreaterThan(0, $crawler->filter('[role="status"]')->count(), 'Loader');
        self::assertGreaterThan(0, $crawler->filter('input[type="radio"].peer')->count(), 'RadioPills');
        self::assertGreaterThan(0, $crawler->filter('textarea')->count(), 'Textarea');
        self::assertGreaterThan(0, $crawler->filter('button[aria-disabled="true"]')->count(), 'Button désactivé');
        self::assertGreaterThan(0, $crawler->filter('footer')->count(), 'Footer');
        self::assertGreaterThan(0, $crawler->filter('article svg [data-motif]')->count(), 'GiftCard');
    }

    public function testTheCardSectionShowsTheThreeThemesAnimatedAndAtRest(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/_styleguide');

        $section = $crawler->filter('#carte');
        self::assertCount(1, $section, 'La section « Carte » du styleguide manque.');

        foreach (['classique', 'noel', 'anniversaire'] as $theme) {
            self::assertGreaterThan(
                0,
                $section->filter(\sprintf('[data-motif="%s"]', $theme))->count(),
                \sprintf('Le motif « %s » n\'est pas au catalogue.', $theme),
            );
        }

        // L'état animé et l'état au repos sont montrés côte à côte : c'est ce qui rend
        // visible un tracé qui disparaîtrait en mouvement réduit.
        $animated = $section->filter('article')->reduce(
            static fn (Crawler $card): bool => $card->filter('.animate-draw')->count() > 0,
        );
        $atRest = $section->filter('article')->reduce(
            static fn (Crawler $card): bool => 0 === $card->filter('.animate-draw')->count(),
        );

        self::assertGreaterThan(0, $animated->count(), 'Aucune carte animée au catalogue.');
        self::assertGreaterThan(0, $atRest->count(), 'Aucune carte au repos au catalogue.');
    }

    public function testEveryFieldHasAVisibleLabel(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/_styleguide');

        $controls = $crawler->filter('input:not([type="radio"]):not([type="hidden"]), textarea');
        self::assertGreaterThan(0, $controls->count());

        foreach ($controls as $control) {
            $id = $control->getAttribute('id');
            self::assertNotSame('', $id, 'Tout champ doit porter un id pour être relié à son label.');
            self::assertCount(
                1,
                $crawler->filter(\sprintf('label[for="%s"]', $id)),
                \sprintf('Le champ « %s » n\'a pas de label visible.', $id),
            );
        }
    }

    public function testInvalidFieldsPointToTheirErrorMessage(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/_styleguide');

        $invalid = $crawler->filter('[aria-invalid="true"]');
        self::assertGreaterThan(0, $invalid->count(), 'Le styleguide doit montrer des champs en erreur.');

        foreach ($invalid as $field) {
            $describedBy = $field->getAttribute('aria-describedby');
            self::assertNotSame('', $describedBy, 'Un champ invalide doit désigner son message.');

            foreach (explode(' ', $describedBy) as $messageId) {
                self::assertCount(
                    1,
                    $crawler->filter('#'.$messageId),
                    \sprintf('Le message « %s » est référencé mais absent.', $messageId),
                );
            }
        }
    }
}
