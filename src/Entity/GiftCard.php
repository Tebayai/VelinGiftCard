<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CardStatus;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Repository\GiftCardRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Une carte cadeau. Le montant est fictif : aucun paiement n'est rattaché à cet objet.
 *
 * Une carte n'est écrite en base qu'à la fin du tunnel. Pendant les quatre étapes elle
 * vit en session, remplie progressivement ; c'est pourquoi les contraintes sont réparties
 * en groupes de validation, un par étape (voir les constantes STEP_*). Valider le groupe
 * d'une étape ne valide que les champs de cette étape.
 */
#[ORM\Entity(repositoryClass: GiftCardRepository::class)]
#[ORM\Table(name: 'gift_card')]
#[ORM\Index(columns: ['status', 'send_at'], name: 'idx_gift_card_due')]
#[UniqueEntity(fields: ['code'], message: 'Ce code est déjà utilisé.')]
class GiftCard
{
    /** Étape 1 du tunnel : choix du thème. */
    public const string STEP_THEME = 'step_theme';

    /** Étape 2 : choix du montant. */
    public const string STEP_AMOUNT = 'step_amount';

    /** Étape 3 : destinataire, expéditeur et ton. */
    public const string STEP_RECIPIENT = 'step_recipient';

    /** Étape 4 : message et mode d'envoi. */
    public const string STEP_MESSAGE = 'step_message';

    /** Montants acceptés, bornes comprises. Repris des wireframes (écran S2). */
    public const int MIN_AMOUNT = 10;
    public const int MAX_AMOUNT = 500;

    /** Longueur maximale du message affiché sur la carte, imposée par la mise en page. */
    public const int MAX_MESSAGE_LENGTH = 120;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Identifiant public, seul utilisé dans les URL. Tiré au hasard et jamais déduit
     * de l'id, sans quoi n'importe qui pourrait parcourir les cartes des autres.
     *
     * @see \App\Service\CodeGenerator
     */
    #[ORM\Column(length: 12, unique: true)]
    private string $code;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: Theme::class)]
    #[Assert\NotNull(message: 'Choisissez un thème.', groups: [self::STEP_THEME])]
    private ?Theme $theme = null;

    /** En euros, montant entier. Fictif. */
    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez un montant.', groups: [self::STEP_AMOUNT])]
    #[Assert\Range(
        notInRangeMessage: 'Le montant doit être compris entre {{ min }} et {{ max }} euros.',
        min: self::MIN_AMOUNT,
        max: self::MAX_AMOUNT,
        groups: [self::STEP_AMOUNT],
    )]
    private ?int $amount = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indiquez le prénom du destinataire.', normalizer: 'trim', groups: [self::STEP_RECIPIENT])]
    #[Assert\Length(max: 80, maxMessage: 'Ce prénom est trop long ({{ limit }} caractères maximum).', groups: [self::STEP_RECIPIENT])]
    private ?string $recipientFirstName = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Indiquez l\'adresse e-mail du destinataire.', normalizer: 'trim', groups: [self::STEP_RECIPIENT])]
    #[Assert\Email(message: 'Cette adresse e-mail n\'est pas valide.', groups: [self::STEP_RECIPIENT])]
    #[Assert\Length(max: 180, maxMessage: 'Cette adresse est trop longue ({{ limit }} caractères maximum).', groups: [self::STEP_RECIPIENT])]
    private ?string $recipientEmail = null;

    /** Signature affichée au bas de la carte. */
    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indiquez votre prénom, il signera la carte.', normalizer: 'trim', groups: [self::STEP_RECIPIENT])]
    #[Assert\Length(max: 80, maxMessage: 'Ce prénom est trop long ({{ limit }} caractères maximum).', groups: [self::STEP_RECIPIENT])]
    private ?string $senderName = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: Tone::class)]
    #[Assert\NotNull(message: 'Choisissez un ton.', groups: [self::STEP_RECIPIENT])]
    private ?Tone $tone = null;

    /** Détail libre fourni par l'utilisateur, utilisé comme contexte par l'IA. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 200, maxMessage: 'Ce détail est trop long ({{ limit }} caractères maximum).', groups: [self::STEP_RECIPIENT])]
    private ?string $extraDetail = null;

    /**
     * Généré par l'IA puis modifiable. Contenu non fiable : toujours échappé à l'affichage,
     * ce que Twig fait par défaut.
     */
    #[ORM\Column(type: Types::TEXT)]
    // normalizer: sans lui, NotBlank accepte une suite d'espaces, qui donnerait une carte vide.
    #[Assert\NotBlank(message: 'Le message ne peut pas être vide.', normalizer: 'trim', groups: [self::STEP_MESSAGE])]
    #[Assert\Length(
        max: self::MAX_MESSAGE_LENGTH,
        maxMessage: 'Le message ne doit pas dépasser {{ limit }} caractères.',
        groups: [self::STEP_MESSAGE],
    )]
    private ?string $message = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: CardStatus::class)]
    private CardStatus $status = CardStatus::Draft;

    /** Date d'envoi demandée. Renseignée seulement quand le statut est `scheduled`. */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $sendAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * $createdAt n'est là que pour les fixtures et les tests, qui ont besoin de cartes
     * plus anciennes qu'aujourd'hui. En usage normal on laisse la valeur par défaut :
     * c'est préférable à un setter, qui permettrait de réécrire la date n'importe quand.
     */
    public function __construct(string $code, ?\DateTimeImmutable $createdAt = null)
    {
        $this->code = $code;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    /**
     * Cohérence entre le statut et les dates. Une règle qui porte sur deux champs à la
     * fois ne peut pas s'écrire en attribut sur l'un d'eux.
     */
    #[Assert\Callback(groups: [self::STEP_MESSAGE])]
    public function validateSchedule(ExecutionContextInterface $context): void
    {
        if (CardStatus::Scheduled !== $this->status) {
            return;
        }

        if (null === $this->sendAt) {
            $context->buildViolation('Indiquez la date et l\'heure de l\'envoi.')
                ->atPath('sendAt')
                ->addViolation();

            return;
        }

        if ($this->sendAt <= new \DateTimeImmutable()) {
            $context->buildViolation('La date d\'envoi doit être dans le futur.')
                ->atPath('sendAt')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Le code en groupes de quatre (K7M2-QX9T-PA4B) : plus facile à relire et à dicter.
     * Réservé à l'affichage — les URL utilisent getCode().
     */
    public function getFormattedCode(): string
    {
        return implode('-', str_split($this->code, 4));
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    public function getAmount(): ?int
    {
        return $this->amount;
    }

    public function setAmount(?int $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getRecipientFirstName(): ?string
    {
        return $this->recipientFirstName;
    }

    public function setRecipientFirstName(?string $recipientFirstName): static
    {
        $this->recipientFirstName = $recipientFirstName;

        return $this;
    }

    public function getRecipientEmail(): ?string
    {
        return $this->recipientEmail;
    }

    public function setRecipientEmail(?string $recipientEmail): static
    {
        $this->recipientEmail = $recipientEmail;

        return $this;
    }

    public function getSenderName(): ?string
    {
        return $this->senderName;
    }

    public function setSenderName(?string $senderName): static
    {
        $this->senderName = $senderName;

        return $this;
    }

    public function getTone(): ?Tone
    {
        return $this->tone;
    }

    public function setTone(?Tone $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    public function getExtraDetail(): ?string
    {
        return $this->extraDetail;
    }

    public function setExtraDetail(?string $extraDetail): static
    {
        $this->extraDetail = $extraDetail;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getStatus(): CardStatus
    {
        return $this->status;
    }

    public function getSendAt(): ?\DateTimeImmutable
    {
        return $this->sendAt;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Demande un envoi différé. Le statut et la date changent ensemble : les laisser
     * réglables séparément permettrait un `scheduled` sans date.
     */
    public function scheduleFor(\DateTimeImmutable $sendAt): static
    {
        $this->status = CardStatus::Scheduled;
        $this->sendAt = $sendAt;
        $this->sentAt = null;

        return $this;
    }

    /** Annule la programmation et ramène la carte à l'état « enregistrée, non envoyée ». */
    public function unschedule(): static
    {
        $this->status = CardStatus::Draft;
        $this->sendAt = null;

        return $this;
    }

    /** Appelé après le départ effectif de l'e-mail. */
    public function markSent(?\DateTimeImmutable $sentAt = null): static
    {
        $this->status = CardStatus::Sent;
        $this->sentAt = $sentAt ?? new \DateTimeImmutable();

        return $this;
    }

    public function isScheduled(): bool
    {
        return CardStatus::Scheduled === $this->status;
    }

    /**
     * L'heure d'envoi est passée et la carte n'est pas partie : elle est dans la file,
     * ou le prochain balayage du Scheduler l'y mettra. C'est aussi ce que sélectionne
     * GiftCardRepository::findDueForSending().
     */
    public function isDue(?\DateTimeImmutable $now = null): bool
    {
        return $this->isScheduled() && $this->sendAt <= ($now ?? new \DateTimeImmutable());
    }

    public function isSent(): bool
    {
        return CardStatus::Sent === $this->status;
    }
}
