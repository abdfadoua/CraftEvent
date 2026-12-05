<?php

namespace App\Controller;

use App\Repository\ArtisanRepository;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        ArtisanRepository $artisanRepository
    ): Response {
        // On récupère les 6 derniers produits/kits et les 3 premiers artisans pour la vitrine
        return $this->render('home/index.html.twig', [
            'featuredProducts' => $productRepository->findBy([], ['id' => 'DESC'], 6),
            'categories' => $categoryRepository->findAll(),
            'artisans' => $artisanRepository->findBy([], ['id' => 'DESC'], 3),
        ]);
    }
}