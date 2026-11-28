<?php

namespace App\Security\Voter;

use App\Entity\Family;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

#[AsTaggedItem(priority: 1)]
final class FamilyVoter extends Voter
{
    public const EDIT = 'FAMILY_EDIT';
    public const VIEW = 'FAMILY_VIEW';

    public const DELETE = "FAMILY_DELETE";

    protected function supports(string $attribute, mixed $subject): bool
    {
        if(!in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])) {
            return false;
        }

        if(!$subject instanceof Family) {
            return false;
        }
    
        return true;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        // if the user is anonymous, do not grant access
        if (!$user instanceof UserInterface) {
            $vote?->addReason('The user must be logged in to access this resource.');

            return false;
        }

        $family = $subject;

        // ... (check conditions and return true to grant permission) ...
        return match($attribute) {
            self::VIEW => $this->canView($family, $user),
            self::EDIT => $this->canEdit($family, $user, $vote),
            self::DELETE => $this->canDelete($family, $user, $vote),
            default => throw new \LogicException('This code should not be reached!')
        };
    }

    private function canView(Family $family, User $user): bool
    {
        return $family->getUsers()->contains($user);
    }

    private function canEdit(Family $family, User $user, ?Vote $vote): bool
    {
        if($family->getOwner()->getId() === $user->getId() ) {
            return true;
        }

        return false;
    }

    private function canDelete(Family $family, User $user, ?Vote $vote): bool
    {
        if($family->getOwner()->getId() === $user->getId()) {
            return true;
        }

        return false;
    }
}
