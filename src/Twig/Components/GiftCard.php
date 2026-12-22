<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Enum\Theme;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * La carte cadeau : le cœur visuel du projet (charte « Carte », wireframes S0, S4 et R1).
 *
 * <twig:GiftCard theme="noel" :amount="50" message="Pour toi, Camille…" sender="Julien" />
 * <twig:GiftCard :theme="card.theme" :amount="card.amount" :message="card.message"
 *                :sender="card.senderName" :live="true" />
 * <twig:GiftCard theme="classique" :animated="false" />
 *
 * Le composant reçoit des valeurs simples et non l'entité App\Entity\GiftCard : l'aperçu
 * du tunnel n'a qu'un brouillon aux champs vides à montrer, et deux classes de même nom
 * court dans le même rendu seraient une source d'erreurs.
 */
#[AsTwigComponent]
final class GiftCard
{
    /** Affiché tant que le message n'est pas écrit (aperçu du tunnel). */
    public const string MESSAGE_PLACEHOLDER = 'Votre message apparaîtra ici.';

    public const string SENDER_PLACEHOLDER = '…';

    public const string AMOUNT_PLACEHOLDER = '—';

    public Theme $theme = Theme::Classique;

    public ?int $amount = null;

    public ?string $message = null;

    public ?string $sender = null;

    /** Joue le tracé du motif puis la montée du texte. À false, tout est posé d'emblée. */
    public bool $animated = true;

    /**
     * Aperçu en direct du tunnel : pose les cibles du contrôleur Stimulus `card-preview`
     * et rend les trois motifs, un seul visible, pour que le changement de thème se voie
     * sans recharger. La page du destinataire n'embarque pas ce poids.
     */
    public bool $live = false;

    /** Accepte la forme courte (`theme="noel"`) ; une valeur inconnue lève une erreur. */
    public function mount(string|Theme|null $theme = null): void
    {
        if (null !== $theme) {
            $this->theme = $theme instanceof Theme ? $theme : Theme::from($theme);
        }
    }

    public function messageText(): string
    {
        return '' !== trim((string) $this->message) ? (string) $this->message : self::MESSAGE_PLACEHOLDER;
    }

    public function senderText(): string
    {
        return '' !== trim((string) $this->sender) ? (string) $this->sender : self::SENDER_PLACEHOLDER;
    }

    public function amountText(): string
    {
        return null !== $this->amount ? (string) $this->amount : self::AMOUNT_PLACEHOLDER;
    }

    /** Montée du bloc de texte, une fois le motif tracé. Voir CardMotif::drawn(). */
    public function risen(): string
    {
        return $this->animated ? 'animate-rise motion-reduce:animate-none [animation-delay:.9s]' : '';
    }
}
