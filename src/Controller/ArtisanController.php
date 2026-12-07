<?php

namespace App\Controller;

use App\Entity\Artisan;
use App\Form\ArtisanType;
use App\Repository\ArtisanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/artisan')]
final class ArtisanController extends AbstractController
{
    #[Route(name: 'app_artisan_index', methods: ['GET'])]
    public function index(ArtisanRepository $artisanRepository): Response
    {
        return $this->render('artisan/index.html.twig', [
            'artisans' => $artisanRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_artisan_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ARTISAN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $artisan = new Artisan();
        if (!$this->isGranted('ROLE_ADMIN')) {
            $artisan->setUser($this->getUser());
        }

        $form = $this->createForm(ArtisanType::class, $artisan);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handlePhotoUpload($form->get('photoFile')->getData(), $artisan);

            $entityManager->persist($artisan);
            $entityManager->flush();

            $this->addFlash('success', 'Profil artisan créé avec succès !');
            return $this->redirectToRoute('app_artisan_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('artisan/new.html.twig', [
            'artisan' => $artisan,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_artisan_show', methods: ['GET'])]
    public function show(Artisan $artisan): Response
    {
        return $this->render('artisan/show.html.twig', [
            'artisan' => $artisan,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_artisan_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ARTISAN')]
    public function edit(Request $request, Artisan $artisan, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que l'utilisateur connecté est soit ADMIN, soit le propriétaire de cette fiche artisan
        if (!$this->isGranted('ROLE_ADMIN') && $artisan->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez modifier que votre propre profil artisan.');
        }

        $form = $this->createForm(ArtisanType::class, $artisan);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handlePhotoUpload($form->get('photoFile')->getData(), $artisan);

            $entityManager->flush();

            $this->addFlash('success', 'Votre profil artisan et votre photo ont été mis à jour !');
            return $this->redirectToRoute('app_artisan_show', ['id' => $artisan->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('artisan/edit.html.twig', [
            'artisan' => $artisan,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_artisan_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Artisan $artisan, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $artisan->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($artisan);
            $entityManager->flush();
            $this->addFlash('success', 'Artisan supprimé avec succès.');
        }

        return $this->redirectToRoute('app_artisan_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handlePhotoUpload(?UploadedFile $photoFile, Artisan $artisan): void
    {
        if (!$photoFile) {
            return;
        }

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/artisans';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newFilename = uniqid('artisan_') . '.' . ($photoFile->guessExtension() ?: 'jpg');
        $photoFile->move($uploadDir, $newFilename);

        $artisan->setPhoto('artisans/' . $newFilename);
    }
}