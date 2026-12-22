<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Pied de page : la marque et sa promesse, deux colonnes de liens, et la mention
 * « marque fictive » sur un aplat bordeaux profond.
 *
 * La mention est obligatoire sur toutes les pages : Vélin n'existe pas et aucun
 * paiement n'a lieu, cela doit rester lisible partout — y compris en mode réduit.
 *
 * `compact` n'est pas une variante visuelle mais une **réduction de contenu** : sur
 * `/carte/{code}`, le destinataire vient voir sa carte, pas découvrir une arborescence.
 * Il ne reste que la marque, l'accessibilité et la mention. C'est pourquoi un booléen
 * suffit là où la charte demanderait un enum de variantes (décision de l'étape 10).
 */
#[AsTwigComponent]
final class Footer
{
    public string $mention = 'Marque fictive · aucun paiement · projet de portfolio';

    public string $promise = 'Une attention qui se garde.';

    public bool $compact = false;

    /**
     * Les liens sont construits dans le gabarit, qui a `path()` sous la main.
     * Ici ne vivent que les textes, pour qu'ils se corrigent à un seul endroit.
     *
     * @return array{site: string, project: string}
     */
    public function headings(): array
    {
        return ['site' => 'Le site', 'project' => 'Le projet'];
    }
}
