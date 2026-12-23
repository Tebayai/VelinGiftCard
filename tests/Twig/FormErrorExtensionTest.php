<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Twig\FormErrorExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormView;

/**
 * Les deux fonctions Twig qui affichent les erreurs de formulaire.
 *
 * Le projet ne rend jamais un formulaire par `form_row()` : chaque gabarit place
 * ses messages à la main, avec `first_error()` sous le champ et `error_summary()`
 * en haut de l'étape. Ces deux fonctions sont donc le seul chemin par lequel une
 * erreur de saisie atteint l'écran — y compris pour le résumé que le lecteur
 * d'écran annonce en premier.
 *
 * Elles étaient jusqu'ici testées de biais, par les contrôleurs : un formulaire
 * réel, une erreur réelle, et l'on regardait le HTML. Ce test-ci les prend
 * directement, pour couvrir les formes que le tunnel ne produit pas tous les jours.
 */
final class FormErrorExtensionTest extends TestCase
{
    private FormErrorExtension $extension;

    protected function setUp(): void
    {
        $this->extension = new FormErrorExtension();
    }

    public function testExposesTheTwoFunctionsTheTemplatesCall(): void
    {
        $names = array_map(
            static fn ($function): string => $function->getName(),
            $this->extension->getFunctions(),
        );

        self::assertSame(['first_error', 'error_summary'], $names);
    }

    public function testAFieldWithoutErrorsHasNoMessage(): void
    {
        self::assertNull($this->extension->firstError($this->field()));
    }

    /** Un seul message sous un champ : le premier, même s'il y en a plusieurs. */
    public function testOnlyTheFirstMessageOfAFieldIsShown(): void
    {
        $field = $this->field([new FormError('Trop court.'), new FormError('Trop vague.')]);

        self::assertSame('Trop court.', $this->extension->firstError($field));
    }

    public function testTheSummaryIsEmptyWhenTheFormIsValid(): void
    {
        $form = $this->field();
        $form->children = ['email' => $this->field()];

        self::assertSame([], $this->extension->errorSummary($form));
    }

    /**
     * Une erreur de champ porte l'`id` du champ : c'est ce qui permet au résumé
     * d'être une liste de liens vers les champs fautifs.
     */
    public function testAFieldErrorCarriesTheIdThatLinksToIt(): void
    {
        $form = $this->field();
        $form->children = [
            'email' => $this->field([new FormError('Adresse invalide.')], 'recipient_step_recipientEmail'),
        ];

        self::assertSame(
            [['id' => 'recipient_step_recipientEmail', 'message' => 'Adresse invalide.']],
            $this->extension->errorSummary($form),
        );
    }

    /**
     * Une erreur générale — jeton CSRF expiré, contrainte de classe — n'appartient
     * à aucun champ : elle sort avec `id` à null, et le gabarit la rend en texte
     * simple plutôt qu'en lien mort.
     */
    public function testAGlobalErrorHasNoIdToLinkTo(): void
    {
        $form = $this->field([new FormError('Le formulaire a expiré.')]);

        self::assertSame(
            [['id' => null, 'message' => 'Le formulaire a expiré.']],
            $this->extension->errorSummary($form),
        );
    }

    /** Les erreurs générales viennent avant celles des champs, dans l'ordre de lecture. */
    public function testGlobalErrorsComeBeforeFieldErrors(): void
    {
        $form = $this->field([new FormError('Le formulaire a expiré.')]);
        $form->children = [
            'email' => $this->field([new FormError('Adresse invalide.')], 'email'),
            'nom' => $this->field([new FormError('Prénom manquant.')], 'nom'),
        ];

        self::assertSame(
            ['Le formulaire a expiré.', 'Adresse invalide.', 'Prénom manquant.'],
            array_column($this->extension->errorSummary($form), 'message'),
        );
    }

    /**
     * Un champ sans `id` ne doit pas faire tomber le résumé : mieux vaut une
     * entrée sans lien qu'une page d'erreur à la place du formulaire.
     */
    public function testAFieldWithoutAnIdStillAppearsInTheSummary(): void
    {
        $form = $this->field();
        $child = $this->field([new FormError('Champ invalide.')]);
        unset($child->vars['id']);
        $form->children = ['sans_id' => $child];

        self::assertSame(
            [['id' => null, 'message' => 'Champ invalide.']],
            $this->extension->errorSummary($form),
        );
    }

    /**
     * `vars['errors']` vient du moteur de formulaire ; un gabarit ou un thème peut
     * y poser autre chose qu'une liste de FormError. Le cas ne doit pas casser
     * l'affichage de l'étape — c'est un formulaire perdu pour l'utilisateur.
     */
    public function testUnexpectedContentInTheErrorsBagIsIgnored(): void
    {
        $field = $this->field();
        $field->vars['errors'] = 'pas une liste';

        self::assertNull($this->extension->firstError($field));
        self::assertSame([], $this->extension->errorSummary($field));
    }

    /** @param list<FormError> $errors */
    private function field(array $errors = [], string $id = 'champ'): FormView
    {
        $view = new FormView();
        $view->vars['errors'] = $errors;
        $view->vars['id'] = $id;

        return $view;
    }
}
