<?php

namespace App\Security;

use App\Entity\Enum\AccountStatus;
use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class AccountStatusUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if ($user->getAccountStatus() === AccountStatus::BANNED) {
            throw new CustomUserMessageAuthenticationException('Your account has been suspended.');
        }

        if ($user->getAccountStatus() === AccountStatus::ARCHIVED) {
            throw new CustomUserMessageAuthenticationException('Your account is archived. Request a restoration link to recover it.');
        }

        if ($user->getAccountStatus() === AccountStatus::DELETED) {
            throw new CustomUserMessageAuthenticationException('This account has been permanently deleted.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        $this->checkPreAuth($user);
    }
}
