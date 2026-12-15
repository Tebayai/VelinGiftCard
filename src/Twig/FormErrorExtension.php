<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Lit les erreurs d'un formulaire Symfony pour les composants de champ.
 *
 * Les formulaires du tunnel ne sont pas rendus par form_row() mais par nos composants
 * (TextField, RadioPills…), qui attendent un simple message : ces deux fonctions font
 * la traduction, sans logique dans les gabarits.
 */
final class FormErrorExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('first_error', $this->firstError(...)),
            new TwigFunction('error_summary', $this->errorSummary(...)),
        ];
    }

    /** Le premier message d'erreur d'un champ, ou null : un seul message à la fois sous un champ. */
    public function firstError(FormView $field): ?string
    {
        foreach ($field->vars['errors'] ?? [] as $error) {
            if ($error instanceof FormError) {
                return $error->getMessage();
            }
        }

        return null;
    }

    /**
     * Toutes les erreurs du formulaire, pour le résumé en haut de l'étape.
     * `id` permet un lien vers le champ ; il est null pour une erreur générale (jeton CSRF).
     *
     * @return list<array{id: ?string, message: string}>
     */
    public function errorSummary(FormView $form): array
    {
        $summary = [];

        foreach ($form->vars['errors'] ?? [] as $error) {
            $summary[] = ['id' => null, 'message' => $error->getMessage()];
        }

        foreach ($form->children as $child) {
            $message = $this->firstError($child);
            if (null !== $message) {
                $summary[] = ['id' => $child->vars['id'], 'message' => $message];
            }
        }

        return $summary;
    }
}
