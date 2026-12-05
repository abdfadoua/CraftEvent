<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/product')]
final class ProductController extends AbstractController
{
    #[Route(name: 'app_product_index', methods: ['GET'])]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $keyword = $request->query->get('q');
        $categoryId = $request->query->get('category') ? (int) $request->query->get('category') : null;
        $type = $request->query->get('type');
        $maxPrice = $request->query->get('max_price') !== null && $request->query->get('max_price') !== ''
            ? (float) $request->query->get('max_price')
            : null;

        $products = $productRepository->searchAndFilter($keyword, $categoryId, $type, $maxPrice);

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'categories' => $categoryRepository->findAll(),
            'filters' => [
                'q' => $keyword,
                'category' => $categoryId,
                'type' => $type,
                'max_price' => $maxPrice,
            ],
        ]);
    }

#[Route('/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $newFilename = uniqid('craft_') . '.' . $imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads',
                    $newFilename
                );
                $product->setImage($newFilename);
            }

            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Le produit / kit a bien été ajouté avec sa photo !');
            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

#[Route('/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $newFilename = uniqid('craft_') . '.' . $imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads',
                    $newFilename
                );
                $product->setImage($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le produit / kit a bien été mis à jour !');
            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            // Vérifier si le produit est lié à des réservations existantes
            if ($product->getOrderItems()->count() > 0) {
                $this->addFlash('danger', 'Impossible de supprimer cet article car il est présent dans des réservations existantes.');
                return $this->redirectToRoute('app_product_edit', ['id' => $product->getId()]);
            }

            $entityManager->remove($product);
            $entityManager->flush();

            $this->addFlash('success', 'Le produit / kit a été supprimé du catalogue.');
        }

        return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/reserver', name: 'app_product_reserver', methods: ['POST'])]
    public function reserver(
        Product $product,
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('warning', 'Veuillez vous connecter pour réserver.');
            return $this->redirectToRoute('app_login');
        }

        $dateDebut = new \DateTime($request->request->get('date_debut'));
        $dateFin = new \DateTime($request->request->get('date_fin'));
        $quantite = (int) $request->request->get('quantite', 1);

        if ($dateDebut > $dateFin) {
            $this->addFlash('danger', 'La date de fin doit être après la date de début.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $stockDispo = $productRepository->getStockDisponible($product, $dateDebut, $dateFin);

        if ($quantite > $stockDispo) {
            $this->addFlash('danger', sprintf(
                'Stock insuffisant sur cette période. Disponibilité restante : %d exemplaire(s).',
                $stockDispo
            ));
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $jours = max(1, $dateDebut->diff($dateFin)->days + 1);
        $montantTotal = $product->getPrixJournalier() * $quantite * $jours;

        $order = new Order();
        $order->setReference('CMD-' . date('Y') . '-' . random_int(1000, 9999));
        $order->setClient($user);
        $order->setDateDebut($dateDebut);
        $order->setDateFin($dateFin);
        $order->setStatut('CONFIRMEE');
        $order->setMontantTotal($montantTotal);

        $orderItem = new OrderItem();
        $orderItem->setProduct($product);
        $orderItem->setQuantite($quantite);
        $orderItem->setPrixUnitaire($product->getPrixJournalier());

        $order->addOrderItem($orderItem);

        $entityManager->persist($order);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Location %s confirmée ! Total : %.2f DT.', $order->getReference(), $montantTotal));

        return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
    }
}