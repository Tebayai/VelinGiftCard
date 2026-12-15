<?php

declare(strict_types=1);

namespace App\Enum;

use App\Entity\GiftCard;

/**
 * Les quatre étapes du tunnel de création, dans l'ordre.
 *
 * La valeur est le segment d'URL (`/creer/montant`) : en français, comme tout ce que
 * l'utilisateur voit. Chaque étape correspond à un groupe de validation de GiftCard ;
 * une étape est « terminée » quand son groupe passe, sans autre indicateur à tenir à jour.
 */
enum TunnelStep: string
{
    case Theme = 'theme';
    case Amount = 'montant';
    case Recipient = 'destinataire';
    case Message = 'apercu';

    /** Position affichée dans le stepper, à partir de 1. */
    public function number(): int
    {
        return match ($this) {
            self::Theme => 1,
            self::Amount => 2,
            self::Recipient => 3,
            self::Message => 4,
        };
    }

    /** Nom court de l'étape, dans le stepper. */
    public function label(): string
    {
        return match ($this) {
            self::Theme => 'Thème',
            self::Amount => 'Montant',
            self::Recipient => 'Destinataire',
            self::Message => 'Aperçu et envoi',
        };
    }

    /** Titre de l'écran sur desktop, où le stepper horizontal porte déjà le nom court. */
    public function title(): string
    {
        return match ($this) {
            self::Theme => 'Choisissez un thème',
            self::Amount => 'Choisissez un montant',
            self::Recipient => 'À qui offrez-vous cette carte ?',
            self::Message => 'Aperçu et envoi',
        };
    }

    /** Intitulé de la ligne repliée d'une étape terminée : « Pour · Camille ». */
    public function summaryLabel(): string
    {
        return match ($this) {
            self::Recipient => 'Pour',
            default => $this->label(),
        };
    }

    public function validationGroup(): string
    {
        return match ($this) {
            self::Theme => GiftCard::STEP_THEME,
            self::Amount => GiftCard::STEP_AMOUNT,
            self::Recipient => GiftCard::STEP_RECIPIENT,
            self::Message => GiftCard::STEP_MESSAGE,
        };
    }

    public function next(): ?self
    {
        return self::cases()[$this->number()] ?? null;
    }

    public function previous(): ?self
    {
        return self::cases()[$this->number() - 2] ?? null;
    }

    public function isLast(): bool
    {
        return null === $this->next();
    }
}
