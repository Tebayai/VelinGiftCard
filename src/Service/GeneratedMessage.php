<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Un message proposé pour la carte, et d'où il vient.
 *
 * L'origine n'est pas un détail d'implémentation : l'étape 4 ne dit pas la même chose
 * selon que l'IA a écrit le texte ou qu'elle n'a pas répondu (décision D14). Un simple
 * `?string` obligerait l'appelant à deviner.
 */
final readonly class GeneratedMessage
{
    private function __construct(
        public string $text,
        public bool $fromAi,
        /** Vrai seulement si l'API a été appelée et n'a pas abouti : c'est ce qui s'annonce. */
        public bool $failed,
    ) {
    }

    public static function ai(string $text): self
    {
        return new self($text, true, false);
    }

    /** L'IA n'est pas configurée : on écrit le repli, sans rien annoncer. */
    public static function unavailable(string $text): self
    {
        return new self($text, false, false);
    }

    /** L'IA a été appelée et n'a pas abouti : le repli est écrit, et l'échec se dit. */
    public static function failed(string $text): self
    {
        return new self($text, false, true);
    }
}
