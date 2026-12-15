<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fin du tunnel : la carte quitte la session et entre en base, avec son code public.
 *
 * C'est le seul endroit où une carte est écrite pendant la création : il n'existe
 * donc jamais de ligne incomplète.
 */
final class CardCreator
{
    public function __construct(
        private readonly CardDraft $draft,
        private readonly CodeGenerator $codes,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param GiftCard $completed la carte validée à la dernière étape ; son code vide
     *                            est remplacé par un code tiré maintenant
     */
    public function create(GiftCard $completed): GiftCard
    {
        // Le code n'a pas de setter : on repasse par le brouillon pour obtenir
        // la même carte, construite cette fois avec son vrai code.
        $this->draft->save($completed);
        $card = $this->draft->card($this->codes->generate());

        $this->entityManager->persist($card);
        $this->entityManager->flush();

        $this->draft->clear();

        return $card;
    }
}
