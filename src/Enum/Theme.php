<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Thème visuel de la carte : il détermine le motif SVG et les couleurs de l'illustration.
 *
 * La valeur est stockée en base telle quelle (colonne `theme`). Les libellés sont ici
 * parce qu'ils sont du contenu, pas du style : aucune classe Tailwind dans cet espace de noms.
 */
enum Theme: string
{
    case Classique = 'classique';
    case Noel = 'noel';
    case Anniversaire = 'anniversaire';

    public function label(): string
    {
        return match ($this) {
            self::Classique => 'Classique',
            self::Noel => 'Noël',
            self::Anniversaire => 'Anniversaire',
        };
    }

    /**
     * Phrase lue par le lecteur d'écran à la place du motif décoratif.
     */
    public function illustrationLabel(): string
    {
        return match ($this) {
            self::Classique => 'Motif de filets entrelacés',
            self::Noel => 'Motif de branches de sapin et d\'étoiles',
            self::Anniversaire => 'Motif de confettis et de rubans',
        };
    }
}
