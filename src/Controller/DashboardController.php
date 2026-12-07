<?php

namespace App\Controller;

use App\Repository\ArtisanRepository;
use App\Repository\CategoryRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        ArtisanRepository $artisanRepository,
        CategoryRepository $categoryRepository,
        UserRepository $userRepository
    ): Response {
        $allOrders = $orderRepository->findBy([], ['id' => 'DESC']);
        $allProducts = $productRepository->findAll();
        $allUsers = $userRepository->findAll();

        $chiffreAffaires = 0.0;
        $statutsCount = [
            'CONFIRMEE' => 0,
            'EN_ATTENTE' => 0,
            'TERMINEE' => 0,
            'ANNULEE' => 0,
        ];

        foreach ($allOrders as $order) {
            $statut = $order->getStatut() ?? 'EN_ATTENTE';
            $statutsCount[$statut] = ($statutsCount[$statut] ?? 0) + 1;

            if (in_array($statut, ['CONFIRMEE', 'TERMINEE'], true)) {
                $chiffreAffaires += (float) $order->getMontantTotal();
            }
        }

        $nbMateriel = 0;
        $nbKits = 0;
        $lowStockProducts = [];

        foreach ($allProducts as $product) {
            if ($product->getType() === 'KIT_ATELIER') {
                $nbKits++;
            } else {
                $nbMateriel++;
            }

            if ($product->getStockTotal() <= 2) {
                $lowStockProducts[] = $product;
            }
        }

        $nbArtisansUsers = 0;
        $nbClientsUsers = 0;
        foreach ($allUsers as $u) {
            if (in_array('ROLE_ARTISAN', $u->getRoles(), true)) {
                $nbArtisansUsers++;
            } elseif (!in_array('ROLE_ADMIN', $u->getRoles(), true)) {
                $nbClientsUsers++;
            }
        }

        return $this->render('dashboard/index.html.twig', [
            'chiffre_affaires' => $chiffreAffaires,
            'total_orders' => count($allOrders),
            'total_products' => count($allProducts),
            'total_artisans' => $artisanRepository->count([]),
            'total_categories' => $categoryRepository->count([]),
            'total_users' => count($allUsers),
            'nb_clients' => $nbClientsUsers,
            'nb_artisans_users' => $nbArtisansUsers,
            'statuts_count' => $statutsCount,
            'nb_materiel' => $nbMateriel,
            'nb_kits' => $nbKits,
            'low_stock_products' => $lowStockProducts,
            'recent_orders' => array_slice($allOrders, 0, 6),
        ]);
    }
}