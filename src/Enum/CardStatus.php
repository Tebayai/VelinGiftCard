<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Cycle de vie d'une carte.
 *
 * Une carte n'est écrite en base qu'à la fin du tunnel : il n'existe donc pas de
 * brouillon incomplet. `Draft` signifie « enregistrée, pas encore envoyée » — par
 * exemple une carte dont on a seulement téléchargé le PDF.
 */
enum CardStatus: string
{
    /** Créée et complète, aucun envoi demandé. */
    case Draft = 'draft';

    /** Envoi programmé : `sendAt` est renseigné, le Scheduler s'en chargera. */
    case Scheduled = 'scheduled';

    /** E-mail parti : `sentAt` est renseigné. */
    case Sent = 'sent';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Non envoyée',
            self::Scheduled => 'Envoi programmé',
            self::Sent => 'Envoyée',
        };
    }
}
