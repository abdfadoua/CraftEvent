<?php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function getTotalChiffreAffaires(): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('COALESCE(SUM(o.montantTotal), 0)')
            ->where('o.statut IN (:statuts)')
            ->setParameter('statuts', ['CONFIRMEE', 'EN_COURS', 'TERMINEE'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $result;
    }

    public function countOrdersByStatut(): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.statut, COUNT(o.id) as total')
            ->groupBy('o.statut')
            ->getQuery()
            ->getResult();
    }
}