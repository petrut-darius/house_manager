<?php

namespace App\Controller;

use App\Entity\Family;
use App\Entity\Location;
use App\Entity\User;
use App\Form\LocationType;
use App\Security\Voter\FamilyVoter;
use App\Security\Voter\LocationVoter;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class LocationController extends AbstractController
{
    #[Route('/families/{id}/locations', name: 'app_locations', requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::VIEW, "family")]
    public function index(#[MapEntity(id: 'id')] Family $family): Response
    {
        if(!$family) {
            throw $this->createNotFoundException();
        }

        $locations = $family->getLocations();

        return $this->render('location/index.html.twig', [
            "family" => $family,
            "locations" => $locations,
        ]);
    }

    #[Route("/locations/new", name: "app_location_new", methods: ["GET", "POST"])]
    #[IsGranted("ROLE_USER")]
    public function createLocation(Request $request, EntityManagerInterface $entityManager, FileUploader $fileUploader, #[CurrentUser] User $user): Response 
    {
        $form = $this->createForm(LocationType::class, options: ["user" => $user]);//is_edit -> false by default
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $location = $form->getData();

            $photo = $form->get("photo")->getData();
            $photoFilename = $fileUploader->upload($photo);
            $location->setPhotoFilename($photoFilename);


            $entityManager->persist($location);
            $entityManager->flush();

            $this->addFlash("success", "You added the location to the family.");

            return $this->redirectToRoute("app_location_show", [ "id" => $location->getId() ]);
        }

        return $this->render('location/new.html.twig', [
            "form" => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route("/locations/{id}/edit", name: "app_location_edit", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(LocationVoter::EDIT, "location")]
    public function editLocation(Request $request, Location $location, EntityManagerInterface $entityManager, FileUploader $fileUploader, Filesystem $fileSystem, #[Target("file_upload")] LoggerInterface $logger, #[CurrentUser] User $user): Response
    {
        $oldPhoto = $location->getPhotoFilename();

        $form = $this->createForm(LocationType::class, $location, options: ["user" => $user, "is_edit" => true]);//is_edit -> false by default
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get("photo")->getData();
            
            if($photo) {
                $photoFilename = $fileUploader->upload($photo);
            
                if($oldPhoto) {
                    try {
                        $oldPhotoPath = $this->getParameter("photos_directory") . "/" . $oldPhoto;
                        $fileSystem->remove($oldPhotoPath);
                    }catch(FileException $e) {
                        $logger->error("The photo($oldPhoto) hasn't been deleted on the update of the location image.", [
                            "line" => $e->getLine(),
                            "exception_code" => $e->getCode(),
                            "error" => $e->getMessage(),
                            "file" => $oldPhoto,
                        ]);
                    }
                }

                $location->setPhotoFilename($photoFilename);
            }
            
            $entityManager->flush();

            $this->addFlash("success", "You added the location to the family.");

            return $this->redirectToRoute("app_location_show", [ "id" => $location->getId() ]);
        }

        return $this->render('location/new.html.twig', [
            "form" => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route("/locations/{id}", "app_location_show", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(LocationVoter::VIEW, "location")]
    public function showLocation(#[MapEntity(id: "id")] Location $location): Response {

        if(!$location) {
            throw $this->createNotFoundException();
        }

        return $this->render('location/show.html.twig', [
            "location" => $location,
        ]);
    }
}
