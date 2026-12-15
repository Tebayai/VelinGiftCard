<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Les deux formes du stepper (voir le composant Stepper).
 *
 * Vertical : la page du tunnel sur mobile, l'étape active contient son formulaire.
 * Horizontal : la barre de progression au-dessus du contenu, à partir de `md:`.
 */
enum StepperOrientation: string
{
    case Vertical = 'vertical';
    case Horizontal = 'horizontal';
}
