<?php

namespace App\Repository;

use App\Entity\OrderItem;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * RÈGLE MÉTIER : Calcule le stock disponible entre deux dates.
     */
    public function getStockDisponible(Product $product, \DateTimeInterface $dateDebut, \DateTimeInterface $dateFin): int
    {
        $quantiteReservee = $this->getEntityManager()->createQueryBuilder()
            ->select('COALESCE(SUM(oi.quantite), 0)')
            ->from(OrderItem::class, 'oi')
            ->join('oi.commande', 'o')
            ->where('oi.product = :product')
            ->andWhere('o.statut IN (:statuts)')
            ->andWhere('o.dateDebut <= :dateFin')
            ->andWhere('o.dateFin >= :dateDebut')
            ->setParameter('product', $product)
            ->setParameter('statuts', ['CONFIRMEE', 'EN_COURS'])
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->getQuery()
            ->getSingleScalarResult();

        return max(0, $product->getStockTotal() - (int) $quantiteReservee);
    }

    /**
     * RECHERCHE ET FILTRAGE : Mot-clé, catégorie, type et prix maximum.
     * @return Product[]
     */
    public function searchAndFilter(?string $keyword, ?int $categoryId, ?string $type, ?float $maxPrice): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c')
            ->orderBy('p.id', 'DESC');

        if (!empty($keyword)) {
            $qb->andWhere('p.nom LIKE :kw OR p.description LIKE :kw')
               ->setParameter('kw', '%' . $keyword . '%');
        }

        if (!empty($categoryId)) {
            $qb->andWhere('c.id = :catId')
               ->setParameter('catId', $categoryId);
        }

        if (!empty($type)) {
            $qb->andWhere('p.type = :type')
               ->setParameter('type', $type);
        }

        if ($maxPrice !== null && $maxPrice > 0) {
            $qb->andWhere('p.prixJournalier <= :maxPrice')
               ->setParameter('maxPrice', $maxPrice);
        }

        return $qb->getQuery()->getResult();
    }
}