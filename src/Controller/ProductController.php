<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\CategoryRepository;
use App\Repository\OrderItemRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/product')]
final class ProductController extends AbstractController
{
#[Route(name: 'app_product_index', methods: ['GET'])]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $q = $request->query->get('q');
        $categoryId = $request->query->getInt('category') ?: null;
        $type = $request->query->get('type');

        $qb = $productRepository->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c')
            ->leftJoin('p.artisan', 'a')
            ->addSelect('a')
            ->orderBy('p.id', 'DESC');

        if ($q) {
            $qb->andWhere('p.nom LIKE :q OR p.description LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        if ($categoryId) {
            $qb->andWhere('c.id = :catId')
               ->setParameter('catId', $categoryId);
        }

        if ($type) {
            $qb->andWhere('p.type = :type')
               ->setParameter('type', $type);
        }

        return $this->render('product/index.html.twig', [
            'products' => $qb->getQuery()->getResult(),
            'categories' => $categoryRepository->findAll(),
            'current_q' => $q,
            'current_category' => $categoryId,
            'current_type' => $type,
        ]);
    }

    #[Route('/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ARTISAN')]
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

            $this->addFlash('success', 'Le produit ou kit a été ajouté au catalogue avec succès !');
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

    #[Route('/{id}/reserve', name: 'app_product_reserve', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function reserve(
        Request $request,
        Product $product,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérification du jeton CSRF
        if (!$this->isCsrfTokenValid('reserve' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $dateDebutStr = $request->request->get('date_debut');
        $dateFinStr = $request->request->get('date_fin');
        $quantite = max(1, (int) $request->request->get('quantite', 1));

        // 1. Validation des dates
        if (!$dateDebutStr || !$dateFinStr) {
            $this->addFlash('danger', 'Veuillez renseigner une date de début et une date de fin.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        try {
            $dateDebut = new \DateTime($dateDebutStr);
            $dateFin = new \DateTime($dateFinStr);
        } catch (\Exception $e) {
            $this->addFlash('danger', 'Format de date invalide.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        $today = new \DateTime('today');
        if ($dateDebut < $today) {
            $this->addFlash('danger', 'La date de début ne peut pas être antérieure à aujourd\'hui.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        if ($dateFin < $dateDebut) {
            $this->addFlash('danger', 'La date de fin doit être postérieure ou égale à la date de début.');
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        // 2. Vérification automatique de disponibilité sur la période demandée
        $availableStock = $productRepository->getAvailableStock($product, $dateDebut, $dateFin);

        if ($availableStock < $quantite) {
            $this->addFlash(
                'danger',
                sprintf(
                    'Réservation impossible : seulement %d unité(s) disponible(s) du %s au %s (vous en avez demandé %d).',
                    $availableStock,
                    $dateDebut->format('d/m/Y'),
                    $dateFin->format('d/m/Y'),
                    $quantite
                )
            );
            return $this->redirectToRoute('app_product_show', ['id' => $product->getId()]);
        }

        // 3. Calcul du nombre de jours et du montant total
        $nbJours = max(1, $dateDebut->diff($dateFin)->days + 1);
        $montantTotal = $product->getPrixJournalier() * $quantite * $nbJours;

        // 4. Création et CONFIRMATION AUTOMATIQUE de la location
        $order = new Order();
        $order->setClient($this->getUser());
        $order->setReference('CMD-' . strtoupper(uniqid()));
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

        $this->addFlash(
            'success',
            sprintf(
                'Votre location (%s) est confirmée automatiquement pour %d jour(s) — Total : %.2f DT.',
                $order->getReference(),
                $nbJours,
                $montantTotal
            )
        );

        return $this->redirectToRoute('app_order_index');
    }

    #[Route('/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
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

            $this->addFlash('success', 'Le produit ou kit a été mis à jour !');
            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(
        Request $request,
        Product $product,
        OrderItemRepository $orderItemRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete' . $product->getId(), $request->getPayload()->getString('_token'))) {
            $usedCount = $orderItemRepository->count(['product' => $product]);
            if ($usedCount > 0) {
                $this->addFlash('danger', 'Impossible de supprimer cet article car il est lié à des locations existantes.');
                return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
            }

            $entityManager->remove($product);
            $entityManager->flush();
            $this->addFlash('success', 'Article supprimé avec succès.');
        }

        return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
    }
}