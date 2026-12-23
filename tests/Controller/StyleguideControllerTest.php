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

    /**
     * L'e-mail est un support contraint : aucun des composants du site ne s'y applique,
     * seul un rendu complet dit s'il tient debout.
     */
    public function testTheEmailPreviewRendersForTheThreeThemes(): void
    {
        $client = static::createClient();

        foreach (['classique' => 'laurier', 'noel' => 'Sapin', 'anniversaire' => 'Gâteau'] as $theme => $motifWord) {
            $crawler = $client->request('GET', '/_styleguide/email/'.$theme);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Une attention de la part de Julien');
            self::assertSelectorTextContains('body', 'Montant fictif');
            self::assertStringContainsString(
                $motifWord,
                (string) $crawler->filter('img')->attr('alt'),
                \sprintf('Le motif du thème « %s » n\'est pas décrit.', $theme),
            );
            self::assertCount(
                1,
                $crawler->filter('a:contains("Découvrir ma carte")'),
                'Un seul bouton, vers la carte.',
            );
        }
    }

    /** Le PDF se retouche dans le navigateur : relancer Dompdf à chaque essai est intenable. */
    public function testThePdfPreviewRendersForTheThreeThemes(): void
    {
        $client = static::createClient();

        foreach (['classique', 'noel', 'anniversaire'] as $theme) {
            $crawler = $client->request('GET', '/_styleguide/pdf/'.$theme);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('body', 'K7M2-QX9T-PA4B');
            self::assertSelectorTextContains('body', 'montant fictif');
            // AssetMapper ajoute une empreinte au nom du fichier : on vise le thème.
            self::assertMatchesRegularExpression(
                '#/images/motifs/'.$theme.'-\w+\.png$#',
                (string) $crawler->filter('img')->attr('src'),
            );
        }
    }

    public function testTheMotifImageIsServedAsAnSvg(): void
    {
        $client = static::createClient();
        $client->request('GET', '/_styleguide/motif/noel.svg');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/svg+xml');
        self::assertStringContainsString('data-motif="noel"', (string) $client->getResponse()->getContent());
    }

    /** La source de l'image de partage, d'où sort `public/og-image.png`. */
    public function testTheShareImageSourceIsServedAsAnSvg(): void
    {
        $client = static::createClient();
        $client->request('GET', '/_styleguide/og.svg');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/svg+xml');

        $svg = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('width="1200" height="630"', $svg);
        self::assertStringContainsString('data-motif="classique"', $svg);
    }

    public function testEveryFieldHasAVisibleLabel(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/_styleguide');

        $controls = $crawler->filter('input:not([type="radio"]):not([type="hidden"]), textarea');
        self::assertGreaterThan(0, $controls->count());

        foreach ($controls as $control) {
            self::assertInstanceOf(\DOMElement::class, $control);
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
            self::assertInstanceOf(\DOMElement::class, $field);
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
