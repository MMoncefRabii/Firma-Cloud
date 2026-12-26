<?php

namespace App\Tests\Security;

use App\Entity\Enum\AccountStatus;
use App\Entity\User;
use App\Security\AccountStatusUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class AccountStatusUserCheckerTest extends TestCase
{
    public function testActiveUserPassesBothAuthenticationChecks(): void
    {
        $checker = new AccountStatusUserChecker();
        $user = new User();

        $checker->checkPreAuth($user);
        $checker->checkPostAuth($user);

        self::assertSame(AccountStatus::ACTIVE, $user->getAccountStatus());
    }

    /**
     * @dataProvider blockedAccounts
     */
    public function testBlockedStatusesAreRejectedBeforeAndAfterAuthentication(
        AccountStatus $status,
        string $expectedMessage,
    ): void {
        $checker = new AccountStatusUserChecker();
        $user = (new User())->setAccountStatus($status);

        foreach (['checkPreAuth', 'checkPostAuth'] as $method) {
            try {
                $checker->$method($user);
                self::fail(sprintf('Expected %s to reject %s accounts.', $method, $status->value));
            } catch (CustomUserMessageAuthenticationException $exception) {
                self::assertSame($expectedMessage, $exception->getMessage());
            }
        }
    }

    public static function blockedAccounts(): iterable
    {
        yield 'banned' => [AccountStatus::BANNED, 'Your account has been suspended.'];
        yield 'archived' => [
            AccountStatus::ARCHIVED,
            'Your account is archived. Request a restoration link to recover it.',
        ];
        yield 'deleted' => [AccountStatus::DELETED, 'This account has been permanently deleted.'];
    }
}
