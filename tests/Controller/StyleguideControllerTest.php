<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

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
