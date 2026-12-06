<?php

namespace App\Controller;

use App\Security\PasswordResetManager;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * "Mot de passe oublié" for admins: an e-mail with a one-hour, single-use link.
 * In demo mode (APP_DEMO=1) no e-mail is sent and the demo password cannot be changed.
 */
#[Route('/reset-password')]
class ResetPasswordController extends AbstractController
{
    public function __construct(
        private PasswordResetManager $resets,
        #[Autowire('%env(bool:APP_DEMO)%')] private bool $demo,
    ) {
    }

    #[Route('', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        MailerInterface $mailer,
        RateLimiterFactory $passwordResetLimiter,
        LoggerInterface $logger,
        #[Autowire('%env(MAILER_FROM)%')] string $mailerFrom,
    ): Response {
        if ($this->demo) {
            return $this->render('security/forgot_password.html.twig', ['demo' => true]);
        }

        if (!$request->isMethod('POST')) {
            return $this->render('security/forgot_password.html.twig', ['demo' => false]);
        }

        if (!$this->isCsrfTokenValid('forgot-password', $request->getPayload()->getString('_csrf_token'))) {
            $this->addFlash('danger', 'Le formulaire a expiré, merci de réessayer.');

            return $this->redirectToRoute('app_forgot_password');
        }

        $email = $request->getPayload()->getString('email');
        $limit = $passwordResetLimiter->create(($request->getClientIp() ?? 'unknown').'|'.mb_strtolower($email))->consume();
        if (!$limit->isAccepted()) {
            $this->addFlash('danger', 'Trop de demandes. Réessayez dans quelques minutes.');

            return $this->redirectToRoute('app_forgot_password', status: Response::HTTP_SEE_OTHER);
        }

        $reset = $this->resets->createToken($email);
        if (null !== $reset) {
            [$user, $token] = $reset;
            try {
                $mailer->send((new TemplatedEmail())
                    ->from(new Address($mailerFrom, 'MisterBin'))
                    ->to($user->getEmail())
                    ->subject('MisterBin : réinitialisation de votre mot de passe')
                    ->htmlTemplate('emails/reset_password.html.twig')
                    ->textTemplate('emails/reset_password.txt.twig')
                    ->context([
                        'reset_url' => $this->generateUrl('app_reset_password', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
                    ]));
            } catch (TransportExceptionInterface $e) {
                $logger->error('Password reset e-mail could not be sent: {message}', ['message' => $e->getMessage()]);
            }
        }

        // Same answer whether the account exists or not (no account enumeration).
        $this->addFlash('success', 'Si un compte admin correspond à cette adresse, un e-mail avec un lien valable 1 heure vient d\'être envoyé.');

        return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
    public function reset(Request $request, string $token): Response
    {
        if ($this->demo) {
            return $this->render('security/forgot_password.html.twig', ['demo' => true]);
        }

        $user = $this->resets->findUserByToken($token);
        if (null === $user) {
            $this->addFlash('danger', 'Ce lien de réinitialisation est invalide ou a expiré. Faites une nouvelle demande.');

            return $this->redirectToRoute('app_forgot_password');
        }

        $error = null;
        if ($request->isMethod('POST')) {
            $password = $request->getPayload()->getString('password');
            if (!$this->isCsrfTokenValid('reset-password', $request->getPayload()->getString('_csrf_token'))) {
                $error = 'Le formulaire a expiré, merci de réessayer.';
            } elseif (mb_strlen($password) < PasswordResetManager::MIN_PASSWORD_LENGTH) {
                $error = sprintf('Le mot de passe doit contenir au moins %d caractères.', PasswordResetManager::MIN_PASSWORD_LENGTH);
            } elseif ($password !== $request->getPayload()->getString('password_confirmation')) {
                $error = 'Les deux mots de passe ne correspondent pas.';
            } else {
                $this->resets->resetPassword($user, $password);
                $this->addFlash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');

                return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'form_error' => $error,
            'min_length' => PasswordResetManager::MIN_PASSWORD_LENGTH,
        ], new Response(status: null === $error ? 200 : 422));
    }
}
