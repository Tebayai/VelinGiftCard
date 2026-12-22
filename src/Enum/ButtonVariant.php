<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Variantes de bouton définies par la charte Vélin.
 *
 * Les classes Tailwind ne sont pas ici mais dans App\Twig\Components\Button :
 * Tailwind ne scanne que les fichiers listés dans tailwind.config.js, et
 * garder les classes près du composant évite de disperser le style.
 */
enum ButtonVariant: string
{
    /** Action principale de l'écran. Un seul par vue. */
    case Primary = 'primary';

    /** Action secondaire : contour bordeaux sur fond clair. */
    case Secondary = 'secondary';

    /** Action discrète, rendue comme un lien souligné (ex. « Régénérer le message »). */
    case Link = 'link';

    /**
     * Action principale posée sur un fond bordeaux profond : aplat or clair, texte
     * bordeaux profond (7,62:1). La variante `primary` y disparaîtrait.
     * Seul emploi actuel : « Ouvrir ma carte », sur la carte fermée (wireframe R1).
     */
    case Or = 'or';
}
