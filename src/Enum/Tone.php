<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Ton du message. Sert uniquement à orienter la génération par l'IA (étape 4 du tunnel)
 * et reste affiché dans le récapitulatif.
 */
enum Tone: string
{
    case Chaleureux = 'chaleureux';
    case Complice = 'complice';
    case Solennel = 'solennel';

    public function label(): string
    {
        return match ($this) {
            self::Chaleureux => 'Chaleureux',
            self::Complice => 'Complice',
            self::Solennel => 'Solennel',
        };
    }

    /**
     * Consigne envoyée au modèle. Isolée ici pour que MessageGenerator n'ait pas à
     * connaître les tons un par un.
     */
    public function instruction(): string
    {
        return match ($this) {
            self::Chaleureux => 'un ton chaleureux et affectueux, sincère et simple',
            self::Complice => 'un ton complice et léger, avec une pointe d\'humour discret',
            self::Solennel => 'un ton solennel et élégant, respectueux, sans familiarité',
        };
    }
}
