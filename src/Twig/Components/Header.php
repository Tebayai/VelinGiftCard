<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * En-tête de site : la marque, et une navigation optionnelle.
 *
 * <twig:Header :links="[{ label: 'Aide', url: '/aide' }]" />
 *
 * Les liens sont passés par l'appelant plutôt que codés en dur : les routes
 * du tunnel et de l'aide n'existeront qu'aux étapes suivantes, et un
 * `path()` vers une route absente ferait planter le rendu.
 *
 * Chaque entrée : { label, url, current (optionnel), desktopOnly (optionnel) }.
 */
#[AsTwigComponent]
final class Header
{
    /** @var array<int, array{label: string, url: string, current?: bool, desktopOnly?: bool}> */
    public array $links = [];

    public string $homeUrl = '/';
}
