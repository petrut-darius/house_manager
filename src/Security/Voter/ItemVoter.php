<?php

namespace App\Security\Voter;

use App\Entity\Item;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

final class ItemVoter extends Voter
{
    public const EDIT = 'ITEM_EDIT';
    public const VIEW = 'ITEM_VIEW';

    public const DELETE = "ITEM_DELETE";

    protected function supports(string $attribute, mixed $subject): bool
    {
        if(!in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])) return false;

        if(!$subject instanceof Item) return false;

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

        $item = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($item, $user),
            self::EDIT => $this->canEdit($item, $user, $vote),
            self::DELETE => $this->canDelete($item, $user, $vote),
            default => throw new \LogicException('This code should not be reached!')
        };
    }

    private function canView(Item $item, User $user): bool
    {
        return $user->getFamilies()->contains($item->getLocation()->getFamily());
    }

    private function canEdit(Item $item, User $user, ?Vote $vote): bool
    {   
        return $user->getFamilies()->contains($item->getLocation()->getFamily());
    }

    private function canDelete(Item $item, User $user, ?Vote $voe): bool
    {
        return $user->getFamilies()->contains($item->getLocation()->getFamily());
    }
}
