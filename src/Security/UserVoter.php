<?php

namespace App\Security;

use App\Entity\Enum\AccountStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use App\Entity\User;

class UserVoter extends Voter
{
    const ACCESS_PAGE = 'ACCESS_PAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS_PAGE && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return in_array('ROLE_USER', $user->getRoles(), true)
            && $user->getAccountStatus() === AccountStatus::ACTIVE;
    }
}
