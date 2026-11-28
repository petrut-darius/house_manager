<?php

namespace App\Controller;

use App\Entity\Item;
use App\Entity\User;
use App\Form\ItemType;
use App\Security\Voter\ItemVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ItemController extends AbstractController
{
    /*
    #[Route('/item', name: 'app_item')]
    public function index(): Response
    {
        return $this->render('item/index.html.twig', [
            'controller_name' => 'ItemController',
        ]);
    }

    */

    #[Route("/items/new", name: "app_items_new")]
    #[IsGranted("ROLE_USER")]
    public function createItem(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ItemType::class, options: ["user" => $user]);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $item = $form->getData();

            //dd($request, $item);

            $entityManager->persist($item);
            $entityManager->flush();

            $this->addFlash("success", "You added the item tot the location.");

            return $this->redirectToRoute("app_location_show", [ "id" => $item->getLocation()->getId() ]);
        }

        return $this->render("item/new.html.twig", [
            "form" => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route("/items/{id}/edit", name: "app_item_edit", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(ItemVoter::EDIT, "item")]
    public function editItem(Request $request, EntityManagerInterface $entityManager, Item $item, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ItemType::class, $item, options: ["user" => $user]);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash("success", "You updated the item tot the location.");

            return $this->redirectToRoute("app_location_show", [ "id" => $item->getLocation()->getId() ]);
        }

        return $this->render("item/edit.html.twig", [
            "form" => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route("/items/{id}", name: "app_item_edit", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(ItemVoter::DELETE, "item")]
    public function removeItem(Item $item, #[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        if(!$item->getLocation()->getFamily()->getUsers()->contains($user)) {
            return $this->json([
                "error" => "You are not part of this family",
            ], 422);
        }

        $locationId = $item->getLocation()->getId();

        $entityManager->remove($item);
        $entityManager->flush();

        $this->addFlash("success", "You deleted the item");
        return $this->redirectToRoute("app_location_show", ["id" => $locationId]);
    }
}
