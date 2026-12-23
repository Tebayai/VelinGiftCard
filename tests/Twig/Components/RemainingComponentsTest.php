<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Enum\IconName;
use App\Enum\Theme;
use App\Twig\Components\Header;
use App\Twig\Components\Icon;
use App\Twig\Components\Loader;
use App\Twig\Components\Textarea;
use App\Twig\Components\ThemeCard;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

/**
 * Les cinq composants qui n'avaient pas de test à eux.
 *
 * Ils sont peu risqués — pas de variante, pas de calcul — mais trois règles les
 * traversent quand même : une icône décorative doit rester hors de l'arbre
 * d'accessibilité, un indicateur d'attente doit survivre à la coupure des
 * animations, et un champ en erreur doit le dire autrement que par sa couleur.
 */
final class RemainingComponentsTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    // ------------------------------------------------------------------ Icon

    /** Le sens est porté par le texte voisin : l'icône ne doit rien annoncer. */
    public function testTheIconStaysOutOfTheAccessibilityTree(): void
    {
        $rendered = (string) $this->renderTwigComponent('Icon', ['name' => 'warning', 'class' => 'h-4 w-4']);

        self::assertStringContainsString('aria-hidden="true"', $rendered);
        self::assertStringNotContainsString('<title', $rendered, 'Un <title> ferait lire l\'icône.');
    }

    public function testTheIconAcceptsItsShortStringForm(): void
    {
        $icon = new Icon();
        $icon->mount('warning');

        self::assertSame(IconName::Warning, $icon->name);
    }

    /** Une faute de frappe dans un gabarit doit se voir tout de suite. */
    public function testAnUnknownIconNameFailsLoudly(): void
    {
        $icon = new Icon();

        $this->expectException(\ValueError::class);
        $icon->mount('cette-icone-nexiste-pas');
    }

    /**
     * Sans `width`/`height`, un <svg> vaut 300×150 et fait déborder son conteneur
     * sur mobile. Le composant ne pose aucune taille : c'est l'appelant qui doit
     * la donner, et le gabarit doit relayer sa classe.
     */
    public function testTheIconRelaysTheSizeItIsGiven(): void
    {
        $rendered = (string) $this->renderTwigComponent('Icon', ['name' => 'check', 'class' => 'h-4 w-4 shrink-0']);

        self::assertStringContainsString('h-4 w-4 shrink-0', $rendered);
    }

    // ---------------------------------------------------------------- Loader

    /**
     * La règle de la charte : rien ne doit rester invisible quand l'animation est
     * coupée. L'anneau s'arrête, le texte reste — et `role="status"` l'annonce
     * sans couper la lecture en cours.
     */
    public function testTheLoaderSurvivesReducedMotion(): void
    {
        $rendered = (string) $this->renderTwigComponent('Loader', ['label' => 'Rédaction de votre message…']);

        self::assertStringContainsString('role="status"', $rendered);
        self::assertStringContainsString('Rédaction de votre message…', $rendered);
        self::assertStringContainsString('motion-reduce:animate-none', $rendered);
    }

    public function testTheLoaderAlwaysSaysSomething(): void
    {
        self::assertNotSame('', (new Loader())->label, 'Un indicateur muet n\'annonce rien.');
    }

    // ---------------------------------------------------------------- Header

    public function testTheHeaderCarriesNoLinkUntilItIsGivenSome(): void
    {
        self::assertSame([], (new Header())->links);
        self::assertSame('/', (new Header())->homeUrl);
    }

    /** Une navigation vide ne doit pas poser un <nav> sans contenu. */
    public function testTheHeaderOnlyRendersANavigationWhenItHasLinks(): void
    {
        self::assertStringNotContainsString('<nav', (string) $this->renderTwigComponent('Header'));

        $withLinks = (string) $this->renderTwigComponent('Header', [
            'links' => [['label' => 'Créer une carte', 'url' => '/creer/theme']],
        ]);

        self::assertStringContainsString('<nav', $withLinks);
        self::assertStringContainsString('Créer une carte', $withLinks);
        self::assertStringContainsString('/creer/theme', $withLinks);
    }

    // -------------------------------------------------------------- Textarea

    /** WCAG 1.4.1 : l'erreur se voit au trait et au texte, pas seulement en rouge. */
    public function testTheTextareaSignalsItsErrorOtherwiseThanByColour(): void
    {
        $field = new Textarea();
        $field->name = 'message';
        $field->error = 'Écrivez quelques mots.';

        self::assertTrue($field->hasError());
        self::assertStringContainsString('border-2', $field->inputClasses(), 'Le trait doit s\'épaissir.');
        self::assertStringContainsString('border-erreur', $field->inputClasses());
        self::assertSame('f-message-erreur', $field->describedBy());
    }

    public function testTheTextareaWithoutErrorKeepsTheOrdinaryBorder(): void
    {
        $field = new Textarea();
        $field->name = 'message';

        self::assertFalse($field->hasError());
        self::assertStringContainsString('border-bordure', $field->inputClasses());
        self::assertStringNotContainsString('border-erreur', $field->inputClasses());
        self::assertNull($field->describedBy(), 'Sans aide ni erreur, l\'attribut ne doit pas être écrit.');
    }

    /** L'aide et l'erreur sont lues dans cet ordre, toutes les deux. */
    public function testTheTextareaLinksBothItsHelpAndItsError(): void
    {
        $field = new Textarea();
        $field->name = 'extraDetail';
        $field->help = 'Un souvenir, une anecdote.';
        $field->error = 'Trop long.';

        self::assertSame('f-extraDetail-aide f-extraDetail-erreur', $field->describedBy());
    }

    // ------------------------------------------------------------- ThemeCard

    /**
     * L'input est un vrai bouton radio masqué par `sr-only` : les flèches du
     * clavier et l'annonce du groupe restent celles du navigateur. Le remplacer
     * par un bouton stylé casserait les deux d'un coup.
     */
    public function testTheThemeCardWrapsARealRadioButton(): void
    {
        $rendered = (string) $this->renderTwigComponent('ThemeCard', [
            'theme' => 'noel',
            'name' => 'theme_step[theme]',
            'checked' => true,
        ]);

        self::assertStringContainsString('type="radio"', $rendered);
        self::assertStringContainsString('sr-only', $rendered);
        self::assertStringContainsString('name="theme_step[theme]"', $rendered);
        self::assertStringContainsString('checked', $rendered);
    }

    public function testTheThemeCardAcceptsItsShortStringForm(): void
    {
        $card = new ThemeCard();
        $card->mount('anniversaire');

        self::assertSame(Theme::Anniversaire, $card->theme);
    }

    public function testAnUnknownThemeFailsLoudly(): void
    {
        $card = new ThemeCard();

        $this->expectException(\ValueError::class);
        $card->mount('halloween');
    }

    /** Chaque thème doit se nommer autrement que par son bandeau coloré. */
    public function testEveryThemeIsNamedInWords(): void
    {
        foreach (Theme::cases() as $theme) {
            $rendered = (string) $this->renderTwigComponent('ThemeCard', [
                'theme' => $theme,
                'name' => 'theme_step[theme]',
            ]);

            self::assertStringContainsString($theme->label(), $rendered);
        }
    }
}
