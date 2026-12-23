<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use App\Enum\TunnelStep;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * La carte en cours de création, conservée en session pendant les quatre étapes.
 *
 * On stocke des valeurs simples plutôt que l'entité sérialisée : une session survit
 * à une modification de la classe, et la carte n'a pas besoin de code avant la fin.
 * Chaque requête reconstruit une GiftCard neuve à partir de ces valeurs.
 */
final class CardDraft
{
    private const string SESSION_KEY = 'velin.card_draft';

    private const string REGENERATIONS_KEY = 'velin.card_draft.regenerations';

    /**
     * Chaque régénération est un appel payant à l'API. Le plafond par brouillon n'est
     * pas la protection contre les abus — c'est la décision D4, ouverte jusqu'à
     * l'étape 11 — mais il tient d'ici là, et il suffit largement à l'usage normal.
     */
    public const int MAX_REGENERATIONS = 5;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * La carte telle que l'utilisateur l'a remplie jusqu'ici.
     *
     * Le code vide convient au tunnel, qui n'enregistre rien ; le vrai code n'est tiré
     * qu'au moment de l'écriture en base (voir CardCreator).
     */
    public function card(string $code = ''): GiftCard
    {
        $data = $this->stored();

        $card = (new GiftCard($code))
            ->setTheme(Theme::tryFrom($this->text($data, 'theme') ?? ''))
            ->setAmount($this->number($data, 'amount'))
            ->setRecipientFirstName($this->text($data, 'recipientFirstName'))
            ->setRecipientEmail($this->text($data, 'recipientEmail'))
            ->setSenderName($this->text($data, 'senderName'))
            ->setTone(Tone::tryFrom($this->text($data, 'tone') ?? ''))
            ->setExtraDetail($this->text($data, 'extraDetail'))
            ->setMessage($this->text($data, 'message'));

        $sendAt = $this->text($data, 'sendAt');

        if (null !== $sendAt) {
            $card->scheduleFor(new \DateTimeImmutable($sendAt));
        }

        return $card;
    }

    /**
     * Ce que la session contient sous notre clé.
     *
     * Une session est un stockage que PHP désérialise : son contenu n'est pas
     * typé, et une session d'une version précédente du site peut très bien
     * rendre autre chose que ce qu'on y a mis. D'où les trois filtres qui
     * suivent, plutôt qu'une annotation qui se contenterait d'affirmer la forme
     * attendue sans rien vérifier.
     *
     * @return array<mixed>
     */
    private function stored(): array
    {
        $data = $this->requestStack->getSession()->get(self::SESSION_KEY, []);

        return \is_array($data) ? $data : [];
    }

    /** @param array<mixed> $data */
    private function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return \is_string($value) ? $value : null;
    }

    /** @param array<mixed> $data */
    private function number(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return \is_int($value) ? $value : null;
    }

    public function save(GiftCard $card): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, [
            'theme' => $card->getTheme()?->value,
            'amount' => $card->getAmount(),
            'recipientFirstName' => $card->getRecipientFirstName(),
            'recipientEmail' => $card->getRecipientEmail(),
            'senderName' => $card->getSenderName(),
            'tone' => $card->getTone()?->value,
            'extraDetail' => $card->getExtraDetail(),
            'message' => $card->getMessage(),
            // Format ATOM : garde le fuseau, pour relire exactement le même instant.
            'sendAt' => $card->isScheduled() ? $card->getSendAt()?->format(\DATE_ATOM) : null,
        ]);
    }

    public function clear(): void
    {
        $session = $this->requestStack->getSession();
        $session->remove(self::SESSION_KEY);
        $session->remove(self::REGENERATIONS_KEY);
    }

    public function regenerations(): int
    {
        $value = $this->requestStack->getSession()->get(self::REGENERATIONS_KEY, 0);

        return \is_int($value) ? $value : 0;
    }

    public function canRegenerate(): bool
    {
        return $this->regenerations() < self::MAX_REGENERATIONS;
    }

    public function countRegeneration(): void
    {
        $this->requestStack->getSession()->set(self::REGENERATIONS_KEY, $this->regenerations() + 1);
    }

    /**
     * Les étapes dont le groupe de validation passe, dans l'ordre du tunnel.
     *
     * @return list<TunnelStep>
     */
    public function completedSteps(): array
    {
        $card = $this->card();

        return array_values(array_filter(
            TunnelStep::cases(),
            fn (TunnelStep $step): bool => 0 === \count($this->validator->validate($card, null, [$step->validationGroup()])),
        ));
    }

    /** La première étape à remplir, ou null si la carte est complète. */
    public function firstIncompleteStep(): ?TunnelStep
    {
        $completed = $this->completedSteps();

        foreach (TunnelStep::cases() as $step) {
            if (!\in_array($step, $completed, true)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Une étape est accessible quand toutes celles qui la précèdent sont remplies :
     * on peut revenir en arrière, pas sauter en avant par l'URL.
     */
    public function isReachable(TunnelStep $step): bool
    {
        $first = $this->firstIncompleteStep();

        return null === $first || $step->number() <= $first->number();
    }
}
