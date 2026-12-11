<?php

declare(strict_types=1);

namespace App\Twig;

/**
 * Partagé par TextField et Textarea : identifiants et liaison `aria-describedby`.
 *
 * Hors du dossier des composants : ce n'est pas un composant, et le dossier
 * `src/Twig/Components` est réservé aux classes rendues par UX TwigComponent.
 */
trait FieldDescription
{
    /** Identifiant du champ. Calculé depuis `name` s'il n'est pas fourni. */
    public ?string $id = null;

    public string $name = '';

    public string $label = '';

    /** Aide permanente sous le champ. */
    public ?string $help = null;

    /** Message d'erreur. Sa présence fait basculer le champ en état d'erreur. */
    public ?string $error = null;

    /** À false, « (facultatif) » apparaît à côté du libellé. */
    public bool $required = true;

    public function fieldId(): string
    {
        return $this->id ?? 'f-'.preg_replace('/[^a-z0-9]+/i', '-', $this->name);
    }

    public function helpId(): string
    {
        return $this->fieldId().'-aide';
    }

    public function errorId(): string
    {
        return $this->fieldId().'-erreur';
    }

    public function hasError(): bool
    {
        return null !== $this->error && '' !== $this->error;
    }

    /**
     * Les deux messages sont liés au champ : le lecteur d'écran lit l'aide
     * puis l'erreur. Renvoie null plutôt qu'une chaîne vide pour que
     * l'attribut ne soit pas écrit du tout.
     */
    public function describedBy(): ?string
    {
        $ids = [];
        if (null !== $this->help && '' !== $this->help) {
            $ids[] = $this->helpId();
        }
        if ($this->hasError()) {
            $ids[] = $this->errorId();
        }

        return [] === $ids ? null : implode(' ', $ids);
    }
}
