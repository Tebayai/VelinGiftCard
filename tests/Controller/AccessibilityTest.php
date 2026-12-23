<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Les règles d'accessibilité que l'audit de l'étape 9 a vérifiées à la main
 * (docs/04-test/audit-accessibilite.md), figées ici pour qu'une régression
 * se voie tout de suite.
 *
 * Ce sont des règles de structure : elles ne lisent aucun style, et ne
 * remplacent donc ni le calcul des contrastes ni l'essai au lecteur d'écran.
 */
final class AccessibilityTest extends WebTestCase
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

    public function testTheHomePageIsAccessible(): void
    {
        $this->assertPageIsSound($this->client->request('GET', '/'));
    }

    public function testTheTextPagesAreAccessible(): void
    {
        $this->assertPageIsSound($this->client->request('GET', '/a-propos'));
        $this->assertPageIsSound($this->client->request('GET', '/accessibilite'));
    }

    /** Le pied de page est sur chaque page : ses liens doivent être atteignables. */
    public function testTheFooterIsReachableFromEveryPage(): void
    {
        foreach (['/', '/a-propos', '/accessibilite', '/creer/theme'] as $url) {
            $crawler = $this->client->request('GET', $url);

            self::assertSelectorExists('footer a[href="/accessibilite"]', $url);
            self::assertStringContainsString(
                'Marque fictive',
                $crawler->filter('footer')->text(),
                $url.' : la mention est partout.',
            );
        }
    }

    public function testEachStepOfTheTunnelIsAccessible(): void
    {
        $this->assertPageIsSound($this->client->request('GET', '/creer/theme'));

        $this->submitTheme();
        $this->assertPageIsSound($this->client->request('GET', '/creer/montant'));

        $this->submitAmount();
        $this->assertPageIsSound($this->client->request('GET', '/creer/destinataire'));

        $this->submitRecipient();
        $this->assertPageIsSound($this->client->request('GET', '/creer/apercu'));
    }

    public function testEachRefusedStepIsAccessible(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        $this->assertPageIsSound($this->client->submit($crawler->selectButton('Continuer')->form()));
        self::assertResponseStatusCodeSame(422);

        $this->submitTheme();
        $crawler = $this->client->request('GET', '/creer/montant');
        $refused = $this->client->submit($crawler->selectButton('Continuer')->form(), [
            'amount_step[customAmount]' => '9999',
        ]);
        $this->assertPageIsSound($refused);

        $this->submitAmount();
        $crawler = $this->client->request('GET', '/creer/destinataire');
        $refused = $this->client->submit($crawler->selectButton('Générer l\'aperçu')->form(), [
            'recipient_step[recipientEmail]' => 'pasunmail',
        ]);
        $this->assertPageIsSound($refused);
    }

    public function testTheCardPageIsAccessibleClosedAndOpen(): void
    {
        $code = $this->storeCard();

        $this->assertPageIsSound($this->client->request('GET', '/carte/'.$code));
        $this->assertPageIsSound($this->client->request('GET', '/carte/'.$code.'?ouverte=1'));
    }

    public function testTheConfirmationIsAccessible(): void
    {
        $code = $this->storeCard();

        $this->assertPageIsSound($this->client->request('GET', '/creer/confirmation/'.$code));
    }

    /** Invisible en dev : seul `debug => false` sert la page de marque. */
    public function testTheNotFoundPageIsAccessible(): void
    {
        // Le client du setUp a déjà démarré le noyau : il faut l'éteindre pour en
        // relancer un sans debug, seul mode où Symfony sert la page de marque.
        self::ensureKernelShutdown();
        $client = static::createClient(['debug' => false]);
        $crawler = $client->request('GET', '/carte/INEXISTANT12');

        self::assertResponseStatusCodeSame(404);
        $this->assertPageIsSound($crawler);
    }

    /** Un résumé d'erreurs en tête, et chaque message relié à son champ. */
    public function testARefusedFormAnnouncesAndLinksItsErrors(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        $crawler = $this->client->submit($crawler->selectButton('Continuer')->form());

        $summary = $crawler->filter('[role="alert"]')->first();
        self::assertCount(1, $summary, 'Un résumé d\'erreurs annoncé.');
        self::assertSame('-1', $summary->attr('tabindex'), 'Hors de l\'ordre de tabulation.');

        $this->submitTheme();
        $this->submitAmount();
        $crawler = $this->client->request('GET', '/creer/destinataire');
        $crawler = $this->client->submit($crawler->selectButton('Générer l\'aperçu')->form(), [
            'recipient_step[recipientEmail]' => 'pasunmail',
        ]);

        $field = $crawler->filter('#recipient_step_recipientEmail');
        self::assertCount(1, $field);
        $described = array_filter(explode(' ', (string) $field->attr('aria-describedby')));
        self::assertNotEmpty($described, 'Le champ refusé renvoie à son message.');

        $messages = '';
        foreach ($described as $id) {
            $messages .= $crawler->filter('#'.$id)->text('');
        }
        self::assertStringContainsString('adresse e-mail', $messages);
    }

    /** L'étape en cours s'annonce, et les étapes faites restent atteignables. */
    public function testTheStepperAnnouncesTheCurrentStep(): void
    {
        $this->submitTheme();
        $crawler = $this->client->request('GET', '/creer/montant');

        // Deux steppers cohabitent dans le DOM : l'horizontal (visible à partir de
        // `md:`) porte la progression, le vertical porte le titre et le formulaire.
        // Chacun ne doit désigner qu'une étape en cours.
        $lists = $crawler->filter('ol');
        self::assertGreaterThan(0, $lists->count());
        foreach ($lists as $list) {
            self::assertLessThanOrEqual(
                1,
                (new Crawler($list))->filter('li[aria-current="step"]')->count(),
                'Une seule étape en cours par liste.',
            );
        }

        $current = $crawler->filter('ol li[aria-current="step"]')->first();
        self::assertStringContainsString('Montant', $current->text());
        self::assertSelectorExists('a[href="/creer/theme"]');
    }

    /** Un lien d'évitement en tête de page, qui mène au contenu. */
    public function testEveryPageOpensOnASkipLink(): void
    {
        foreach (['/', '/creer/theme'] as $url) {
            $crawler = $this->client->request('GET', $url);

            $first = $crawler->filter('body a')->first();
            self::assertSame('#contenu', $first->attr('href'), $url.' : lien d\'évitement en tête.');
            self::assertCount(1, $crawler->filter('main#contenu'), $url.' : le contenu porte la cible.');
        }
    }

    // ---------------------------------------------------------------- règles

    private function assertPageIsSound(Crawler $page): void
    {
        $this->assertLanguageAndTitle($page);
        $this->assertHeadingsAreOrdered($page);
        $this->assertIdentifiersAreUnique($page);
        $this->assertImagesAreDescribed($page);
        $this->assertFieldsAreLabelled($page);
        $this->assertControlsAreNamed($page);
        $this->assertReferencesResolve($page);
        $this->assertLandmarksAreSound($page);
    }

    private function assertLanguageAndTitle(Crawler $page): void
    {
        self::assertNotSame('', (string) $page->filter('html')->attr('lang'), 'La page déclare sa langue.');
        self::assertNotSame('', trim($page->filter('title')->text('')), 'La page a un titre.');
    }

    private function assertHeadingsAreOrdered(Crawler $page): void
    {
        self::assertCount(1, $page->filter('h1'), 'Un seul h1 par page.');

        $previous = 0;
        foreach ($this->elements($page, 'h1, h2, h3, h4, h5, h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if (0 !== $previous) {
                self::assertLessThanOrEqual(
                    $previous + 1,
                    $level,
                    sprintf('Niveau de titre sauté : h%d après h%d (« %s »).', $level, $previous, trim($heading->textContent)),
                );
            }
            $previous = $level;
        }
    }

    private function assertIdentifiersAreUnique(Crawler $page): void
    {
        $seen = [];
        foreach ($this->elements($page, '[id]') as $node) {
            $id = $node->getAttribute('id');
            self::assertArrayNotHasKey($id, $seen, sprintf('L\'identifiant « %s » sert deux fois.', $id));
            $seen[$id] = true;
        }
    }

    private function assertImagesAreDescribed(Crawler $page): void
    {
        foreach ($this->elements($page, 'img') as $image) {
            self::assertTrue(
                $image->hasAttribute('alt'),
                sprintf('<img src="%s"> sans attribut alt.', $image->getAttribute('src')),
            );
        }
    }

    private function assertFieldsAreLabelled(Crawler $page): void
    {
        $labelled = [];
        foreach ($this->elements($page, 'label[for]') as $label) {
            $labelled[$label->getAttribute('for')] = trim($label->textContent);
        }

        foreach ($this->elements($page, 'input, select, textarea') as $field) {
            $type = strtolower($field->getAttribute('type'));
            if (\in_array($type, ['hidden', 'submit', 'button', 'image'], true)) {
                continue;
            }

            $id = $field->getAttribute('id');
            $wrapping = $this->closest($field, 'label');
            $name = $labelled[$id] ?? null;

            self::assertTrue(
                null !== $name
                    || null !== $wrapping
                    || '' !== trim($field->getAttribute('aria-label'))
                    || '' !== trim($field->getAttribute('aria-labelledby')),
                sprintf('Le champ « %s » n\'a pas de libellé.', $field->getAttribute('name') ?: $id),
            );

            // Un <label> enveloppant dont tout le contenu est masqué ne nomme rien.
            if (null === $name && null !== $wrapping && '' === trim($field->getAttribute('aria-label'))) {
                self::assertNotSame(
                    '',
                    $this->visibleText($wrapping),
                    sprintf('Le libellé qui entoure « %s » est vide.', $field->getAttribute('name') ?: $id),
                );
            }
        }
    }

    private function assertControlsAreNamed(Crawler $page): void
    {
        foreach ($this->elements($page, 'a[href], button') as $control) {
            $name = trim($control->getAttribute('aria-label'));
            if ('' === $name) {
                $name = trim($control->getAttribute('aria-labelledby'));
            }
            if ('' === $name) {
                $name = $this->visibleText($control);
            }
            if ('' === $name) {
                foreach ($this->elements(new Crawler($control), 'img[alt], svg[aria-label]') as $graphic) {
                    $name .= $graphic->getAttribute('alt').$graphic->getAttribute('aria-label');
                }
            }

            self::assertNotSame('', trim($name), sprintf(
                '<%s> sans nom accessible (href « %s »).',
                $control->nodeName,
                $control->getAttribute('href'),
            ));

            // Un <button> sans type soumet le formulaire qui l'entoure, par surprise.
            if ('button' === $control->nodeName && null !== $this->closest($control, 'form')) {
                self::assertNotSame('', $control->getAttribute('type'), sprintf(
                    'Le bouton « %s » ne dit pas son type.',
                    trim($control->textContent),
                ));
            }
        }
    }

    private function assertReferencesResolve(Crawler $page): void
    {
        $ids = [];
        foreach ($this->elements($page, '[id]') as $node) {
            $ids[$node->getAttribute('id')] = true;
        }

        foreach (['aria-describedby', 'aria-labelledby', 'aria-controls'] as $attribute) {
            foreach ($this->elements($page, '['.$attribute.']') as $node) {
                foreach (array_filter(explode(' ', $node->getAttribute($attribute))) as $id) {
                    self::assertArrayHasKey($id, $ids, sprintf('%s="%s" ne désigne rien.', $attribute, $id));
                }
            }
        }

        foreach ($this->elements($page, 'a[href^="#"]') as $anchor) {
            $target = substr($anchor->getAttribute('href'), 1);
            if ('' === $target) {
                continue;
            }
            self::assertArrayHasKey($target, $ids, sprintf('L\'ancre « #%s » ne mène nulle part.', $target));
        }
    }

    private function assertLandmarksAreSound(Crawler $page): void
    {
        self::assertCount(1, $page->filter('main'), 'Un seul <main> par page.');

        foreach ($this->elements($page, '[tabindex]') as $node) {
            self::assertLessThanOrEqual(0, (int) $node->getAttribute('tabindex'), sprintf(
                'tabindex="%s" force l\'ordre de tabulation.',
                $node->getAttribute('tabindex'),
            ));
        }

        $navigations = $page->filter('nav');
        if ($navigations->count() > 1) {
            foreach ($this->elements($page, 'nav') as $navigation) {
                self::assertTrue(
                    '' !== trim($navigation->getAttribute('aria-label'))
                        || '' !== trim($navigation->getAttribute('aria-labelledby')),
                    'Plusieurs <nav> sur la page : chacun doit porter un nom.',
                );
            }
        }
    }

    // ---------------------------------------------------------------- outils

    /**
     * Les nœuds que rend un Crawler sont typés `\DOMNode`, alors qu'un sélecteur
     * CSS ne peut désigner que des éléments. Ce passage le dit une seule fois,
     * et l'affirmation est vérifiée plutôt que supposée.
     *
     * @return list<\DOMElement>
     */
    private function elements(Crawler $page, string $selector): array
    {
        $elements = [];

        foreach ($page->filter($selector) as $node) {
            self::assertInstanceOf(\DOMElement::class, $node);
            $elements[] = $node;
        }

        return $elements;
    }

    private function closest(\DOMNode $node, string $tag): ?\DOMElement
    {
        for ($parent = $node->parentNode; null !== $parent; $parent = $parent->parentNode) {
            if ($parent instanceof \DOMElement && $parent->nodeName === $tag) {
                return $parent;
            }
        }

        return null;
    }

    /** Le texte qu'un lecteur d'écran lirait : sans ce qui porte aria-hidden. */
    private function visibleText(\DOMNode $node): string
    {
        if ($node instanceof \DOMElement && 'true' === $node->getAttribute('aria-hidden')) {
            return '';
        }

        if (!$node->hasChildNodes()) {
            return trim($node->textContent);
        }

        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= ' '.($child instanceof \DOMElement ? $this->visibleText($child) : $child->textContent);
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    // -------------------------------------------------------------- fixtures

    private function submitTheme(): void
    {
        $crawler = $this->client->request('GET', '/creer/theme');
        $this->client->submit($crawler->selectButton('Continuer')->form([
            'theme_step[theme]' => Theme::Noel->value,
        ]));
    }

    private function submitAmount(): void
    {
        $crawler = $this->client->request('GET', '/creer/montant');
        $this->client->submit($crawler->selectButton('Continuer')->form([
            'amount_step[preset]' => '50',
        ]));
    }

    private function submitRecipient(): void
    {
        $crawler = $this->client->request('GET', '/creer/destinataire');
        $this->client->submit($crawler->selectButton('Générer l\'aperçu')->form([
            'recipient_step[recipientFirstName]' => 'Camille',
            'recipient_step[recipientEmail]' => 'camille@exemple.fr',
            'recipient_step[senderName]' => 'Julien',
            'recipient_step[tone]' => Tone::Chaleureux->value,
        ]));
    }

    private function storeCard(): string
    {
        $card = new GiftCard('K7M2QX9TPA4B');
        $card->setTheme(Theme::Classique);
        $card->setAmount(50);
        $card->setRecipientFirstName('Camille');
        $card->setRecipientEmail('camille@exemple.fr');
        $card->setSenderName('Julien');
        $card->setTone(Tone::Chaleureux);
        $card->setMessage('Pour toi, Camille, avec toute mon affection.');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($card);
        $entityManager->flush();

        return $card->getCode();
    }
}
