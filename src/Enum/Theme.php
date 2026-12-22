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

    /** Courte description sous le nom du thème, à l'étape 1 du tunnel (wireframe S1). */
    public function description(): string
    {
        return match ($this) {
            self::Classique => 'Monogramme et laurier, pour toute occasion.',
            self::Noel => 'Un sapin au trait et quelques étoiles.',
            self::Anniversaire => 'Trois bougies sur un gâteau.',
        };
    }

    /**
     * Description du motif, pour les supports où il ne peut pas être décoratif :
     * le PNG de l'e-mail aura besoin d'un `alt` (étape 5). Sur le site, le motif est
     * en `aria-hidden` et c'est le contenu de la carte qui porte le sens.
     *
     * Le texte décrit le motif réellement dessiné par le composant CardMotif.
     */
    public function illustrationLabel(): string
    {
        return match ($this) {
            self::Classique => 'Monogramme encadré, entre deux rameaux de laurier',
            self::Noel => 'Sapin au trait, étoile au sommet',
            self::Anniversaire => 'Gâteau et trois bougies allumées',
        };
    }
}
