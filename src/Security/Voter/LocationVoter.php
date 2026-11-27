<?php

namespace App\Security\Voter;

use App\Entity\Location;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

final class LocationVoter extends Voter
{
    public const EDIT = 'LOCATION_EDIT';
    public const VIEW = 'LOCATION_VIEW';

    public const DELETE = "LCOATION_DELETE";

    protected function supports(string $attribute, mixed $subject): bool
    {
        if(!in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])) return false;

        if(!$subject instanceof Location) return false;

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

        $location = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($location, $user),
            self::EDIT => $this->canEdit($location, $user, $vote),
            self::DELETE => $this->canDelete($location, $user, $vote),
            default => throw new \LogicException('This code should not be reached!')
        };
    }

    private function canView(Location $location, User $user): bool
    {
        $families = $user->getFamilies();

        return $families->contains($location->getFamily());
    }

    private function canEdit(Location $location, User $user, ?Vote $vote): bool
    {
        $families = $user->getFamilies();

        return $families->contains($location->getFamily());
    }

    private function canDelete(Location $location, User $user, ?Vote $vote): bool
    {
        $families = $user->getFamilies();

        return $families->contains($location->getFamily());
    }
}
