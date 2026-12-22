<?php

namespace App\Controller;

use App\Entity\Enum\AccountStatus;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;
use Psr\Log\LoggerInterface;

final class AccountLifecycleController extends AbstractController
{
    #[Route('/account/archive', name: 'account_archive', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function archive(
        Request $request,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($user->getAccountStatus() !== AccountStatus::ACTIVE) {
            return $this->redirectToRoute(
                $user->getAccountStatus() === AccountStatus::ARCHIVED ? 'is_archived' : 'app_home'
            );
        }

        if ($request->isMethod('POST')) {
            $csrfToken = $request->request->get('_token');
            if (!is_string($csrfToken) || !$this->isCsrfTokenValid('archive_account', $csrfToken)) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $user->setAccountStatus(AccountStatus::ARCHIVED);
            $user->setIsOnline(false);
            $entityManager->flush();

            $tokenStorage->setToken(null);
            $request->getSession()->invalidate();

            return $this->redirectToRoute('is_archived');
        }

        return $this->render('account/archive.html.twig');
    }

    #[Route('/account/restore', name: 'account_restore_request', methods: ['GET', 'POST'])]
    public function requestRestore(
        Request $request,
        UserRepository $userRepository,
        ResetPasswordHelperInterface $resetPasswordHelper,
        MailerInterface $mailer,
        CsrfTokenManagerInterface $csrfTokenManager,
        LoggerInterface $logger,
    ): Response {
        if ($request->isMethod('POST')) {
            $token = $request->request->get('_token');
            if (!is_string($token) || !$csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('restore_request', $token))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $email = $request->request->get('email');
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $user = $userRepository->findOneBy(['email' => $email]);
                if ($user instanceof User && $this->isEligibleForRestore($user)) {
                    try {
                        $resetToken = $resetPasswordHelper->generateResetToken($user);
                        $emailMessage = (new TemplatedEmail())
                            ->from(new Address('larrymclarens@gmail.com', 'Firma'))
                            ->to((string) $user->getEmail())
                            ->subject('Restore your Firma account')
                            ->htmlTemplate('account/restore_email.html.twig')
                            ->context(['resetToken' => $resetToken]);
                        try {
                            $mailer->send($emailMessage);
                        } catch (\Throwable $exception) {
                            $logger->error('Account restoration email could not be queued.', [
                                'user_id' => $user->getId(),
                                'exception_class' => $exception::class,
                            ]);
                        }
                    } catch (ResetPasswordExceptionInterface) {
                        // Keep the response indistinguishable when a token cannot be issued.
                    }
                }
            }

            $this->addFlash('restore_requested', 'If the account can be restored, a secure link will be sent to its email address.');

            return $this->redirectToRoute('account_restore_request');
        }

        return $this->render('account/request_restore.html.twig', [
            'csrfToken' => $csrfTokenManager->getToken('restore_request')->getValue(),
        ]);
    }

    #[Route('/account/restore/{token}', name: 'account_restore_confirm', methods: ['GET', 'POST'])]
    public function restore(
        string $token,
        Request $request,
        EntityManagerInterface $entityManager,
        ResetPasswordHelperInterface $resetPasswordHelper,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        try {
            $user = $resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface) {
            return $this->render('account/restore_confirm.html.twig', ['canRestore' => false]);
        }

        if (!$user instanceof User || !$this->isEligibleForRestore($user)) {
            return $this->render('account/restore_confirm.html.twig', ['canRestore' => false]);
        }

        if ($request->isMethod('POST')) {
            $csrfToken = $request->request->get('_token');
            if (!is_string($csrfToken) || !$csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('restore_account', $csrfToken))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $user->setAccountStatus(AccountStatus::ACTIVE);
            $user->setIsOnline(false);
            $resetPasswordHelper->removeResetRequest($token);
            $entityManager->flush();

            $this->addFlash('success', 'Your account has been restored. You can now sign in.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('account/restore_confirm.html.twig', [
            'canRestore' => true,
            'csrfToken' => $csrfTokenManager->getToken('restore_account')->getValue(),
        ]);
    }

    private function isEligibleForRestore(User $user): bool
    {
        return $user->getAccountStatus() === AccountStatus::ARCHIVED
            && $user->getArchivedAt() !== null
            && $user->getArchivedAt() > new \DateTimeImmutable('-90 days');
    }
}
