<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Variantes de message d'alerte.
 *
 * Chaque variante combine une couleur ET une icône : la couleur seule ne
 * suffit pas à porter l'information (WCAG 1.4.1).
 */
enum AlertVariant: string
{
    case Error = 'error';
    case Success = 'success';

    public function icon(): IconName
    {
        return match ($this) {
            self::Error => IconName::Warning,
            self::Success => IconName::Check,
        };
    }

    /** Préfixe lu par les lecteurs d'écran, pour ne pas dépendre de la couleur. */
    public function screenReaderPrefix(): string
    {
        return match ($this) {
            self::Error => 'Erreur : ',
            self::Success => 'Succès : ',
        };
    }
}
