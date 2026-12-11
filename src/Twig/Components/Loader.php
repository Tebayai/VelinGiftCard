<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Indicateur d'attente : rédaction du message par l'IA, envoi en cours.
 *
 * <twig:Loader label="Rédaction de votre message…" />
 *
 * `role="status"` annonce le texte sans interrompre la lecture en cours.
 * Quand le mouvement est réduit, l'anneau cesse de tourner mais le texte
 * reste : l'information ne disparaît jamais avec l'animation.
 */
#[AsTwigComponent]
final class Loader
{
    public string $label = 'Chargement…';
}
