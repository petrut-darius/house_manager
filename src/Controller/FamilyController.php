<?php

namespace App\Controller;

use App\Entity\Family;
use App\Entity\Invitation;
use App\Entity\User;
use App\Form\FamilyFormType;
use App\Security\Voter\FamilyVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Mime\Email;

final class FamilyController extends AbstractController
{
    #[Route('/families', name: 'app_family')]
    #[IsGranted("ROLE_USER")]
    public function index(#[CurrentUser] User $user): Response
    {
        $families = $user->getFamilies();

        return $this->render('family/index.html.twig', [
            "families" => $families,
        ]);
    }
    
    #[Route("/families/invitation/{token}/accept", name: "app_family_invitation_accept")]
    #[IsGranted("ROLE_USER")]
    public function acceptInvitation(string $token, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {   
        $invitation = $entityManager->getRepository(Invitation::class)->findOneBy(["token" => $token]);

        //check for status
        if(!$invitation) {
            $this->addFlash("error", "The invitation does not exist.");
        }

        //check for timestamps, can't be accepted after 1 hour


        //check user
        if($invitation->getUser() !== $user) {
            //here add a 404
            $this->addFlash("error", "You can't access this invitation.");
        }

        $family = $invitation->getFamily();
        $familyName = $family->getName();

        $invitation->getFamily()->addUser($invitation->getUser());
        //set invitation status
        $entityManager->flush();

        $this->addFlash("success", "You are now part of the $familyName family.");

        return $this->redirectToRoute("app_family_show", ["id" => $family->getId()]);
    }

    #[Route("/families/new", name: "app_family_new", methods: ["GET", "POST"])]
    #[IsGranted("ROLE_USER")]
    public function createFamiliy(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(FamilyFormType::class);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $family = $form->getData();

            $family->setOwner($user);
            $family->addUser($user);

            $entityManager->persist($family);
            $entityManager->flush();

            $this->addFlash("success", "You created your family space.");

            return $this->redirectToRoute("app_family_show", [ "id" => $family->getId()]);
        }

        return $this->render("family/new.html.twig", [
            "form" => $form,
        ]);
    }

    #[Route("/families/{id}/edit", name: "app_family_edit", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::EDIT, "family")]
    public function editFamily(Request $request, Family $family, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(FamilyFormType::class, $family);
        $form->handleRequest($request);

        if($form->isSubmitted() && $form->isValid()) {
            $family = $form->getData();

            $entityManager->persist($family);
            $entityManager->flush();

            $this->addFlash("success", "You updated your family space.");

            return $this->redirectToRoute("app_family_show", [ "id" => $family->getId()]);
        }

        return $this->render("family/edit.html.twig", [
            "form" => $form,
        ], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route("/families/{id}", name: "app_family_show", requirements: ["id" => "\d+"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::VIEW, "family")]
    public function showFamily(Family $family) :Response
    {
        return $this->render("family/show.html.twig", [
            "family" => $family,
            "users" => $family->getUsers(),
        ]);
    }

    #[Route("/families/{id}/delete", name: "app_family_delete", requirements: ["id" => "\d+"], methods: ["GET"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::DELETE, "family")]
    public function deleteFamily(Family $family, #[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($family);
        $entityManager->flush();

        $this->addFlash("success", "You deleted your family space.");

        return $this->redirectToRoute("app_family");
    }

    #[Route("/families/search-user", name: "app_family_search_user")]
    #[IsGranted("ROLE_USER")]
    public function searchUser(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $query = $request->query->get("q", "");
        
        if(strlen($query) < 7) {
            return $this->json(["error" => "your query does not have 7 elements"], 422);
        }

        if(!str_contains($query, "@") || !str_contains($query, ".")) {
            return $this->json(["error" => "your query doesn't have @ or ."], 422);
        }

        $users = $entityManager->getRepository(User::class)->findUserByMail($query);

        $usersDTO = array_map(fn($u) => [
            "id" => $u->getId(),
            "email" => $u->getEmail(),
        ], $users);

        return $this->json(array_slice($usersDTO, 0, 3), );        
    }

    #[Route("/families/{id}/user/{userId}", name: "app_family_invite", requirements: ["id" => "\d+", "userId" => "\d+"], methods: ["POST"])]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::EDIT, "family")]
    public function inviteUser(Family $family, #[MapEntity(mapping: ['userId' => "id"])] ?User $invitedUser, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {   
        //user doesnt exist
        if(!$invitedUser) {
            return $this->json(["error" => "That user does not exist."], 422);    
        }

        //already a member
        if($invitedUser->getFamilies()->contains($family)) {
            return $this->json(["error" => "The user is already in the family space."], 422);
        }

        //invitation already sent
        $invitationAlreadySent = $entityManager->getRepository(Invitation::class)->findOneBy([
            "user" => $invitedUser,
            "family" => $family,
            "status" => "pending",
        ]);

        if($invitationAlreadySent) {
            return $this->json(["error" => "The invitation is already sent."], 422);
        }

        //create the invitation
        $invitation = new Invitation();
        $invitation->setUser($invitedUser);
        $invitation->setFamily($family);
        $invitation->setToken(Uuid::v4()->toRfc4122());
        $invitation->setStatus("pending");

        $entityManager->persist($invitation);
        $entityManager->flush();

        //send the invitation mail
        $email = (new TemplatedEmail())
                    ->from("eminoviciidarius@gmail.com")
                    ->to($invitedUser->getEmail())
                    ->subject("Family Invitation - House Manager")
                    ->htmlTemplate("mails/invitation.html.twig")
                    ->context([
                        "user" => $invitedUser,
                        "family" => $family,
                        "invitation" => $invitation,
                    ]);

        $mailer->send($email);

        //flash -> invitation sent
        $this->addFlash("success", "The invitation was sent.");

        return $this->json([], 200);
    }

    #[Route("/families/{id}/user/{userId}", name: "app_family_user_delete", requirements: ["id" => "\d+", "userId" => "\d+"], methods: "DELETE")]
    #[IsGranted("ROLE_USER")]
    #[IsGranted(FamilyVoter::DELETE, "family")]
    public function removeUser(Family $family, #[MapEntity(mapping: ["userId" => "id"])] User $user, EntityManagerInterface $entityManager): Response
    {
        if($family->getOwner()->getId() === $user->getId()) {
            return $this->json([
                "error" => "You cannot remove yourself aka the owner",
            ], 422);
        }

        if(!$family->getUsers()->contains($user)) {
            return $this->json([
                "error" => "User is not part of this family."
            ], 422);
        }

        $invitationPending = $entityManager->getRepository(Invitation::class)->findOneBy([
            "user" => $user,
            "family" => $family,
            "status" => "pending"
        ]);

        if($invitationPending) {
            return $this->json([
                "error" => "The user didn't accept the invitation it is still pending"
            ], 422);
        }

        $family->removeUser($user);
        $entityManager->flush();

        return $this->json([], 200);
    }
}
