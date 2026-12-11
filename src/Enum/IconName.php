<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Jeu d'icônes de l'interface. Tracés au trait, `currentColor`, 24×24.
 *
 * Toutes les icônes sont décoratives (`aria-hidden`) : l'information est
 * toujours portée par le texte à côté.
 */
enum IconName: string
{
    /** Coche : étape terminée, choix retenu, succès. */
    case Check = 'check';

    /** Cercle avec point d'exclamation : erreur de saisie, panne de service. */
    case Warning = 'warning';

    /** Anneau partiel, animé en rotation : attente. */
    case Spinner = 'spinner';
}
