<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GiftCard;
use App\Enum\CardStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GiftCard>
 */
class GiftCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GiftCard::class);
    }

    /**
     * Seule façon d'atteindre une carte depuis une URL publique. On ne cherche jamais
     * par id : le code est l'identifiant public.
     */
    public function findOneByCode(string $code): ?GiftCard
    {
        return $this->findOneBy(['code' => $code]);
    }

    public function codeExists(string $code): bool
    {
        return null !== $this->findOneBy(['code' => $code]);
    }

    /**
     * Cartes programmées dont l'heure est passée, les plus anciennes d'abord.
     * Consommée par la tâche du Scheduler à l'étape 5.
     *
     * @return GiftCard[]
     */
    public function findDueForSending(\DateTimeImmutable $now, int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.status = :status')
            ->andWhere('c.sendAt <= :now')
            ->setParameter('status', CardStatus::Scheduled)
            ->setParameter('now', $now)
            ->orderBy('c.sendAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
