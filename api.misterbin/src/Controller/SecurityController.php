<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    /**
     * The only login page (admin area). GET shows the form; the POST is handled by
     * App\Security\UsersAuthenticator, which redirects to the admin dashboard on success.
     * Failed logins are throttled (login_throttling in security.yaml).
     */
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        AuthenticationUtils $authenticationUtils,
        #[Autowire('%env(bool:APP_DEMO)%')] bool $demo,
        #[Autowire('%env(DEMO_ADMIN_EMAIL)%')] string $demoEmail,
        #[Autowire('%env(DEMO_ADMIN_PASSWORD)%')] string $demoPassword,
    ): Response {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin');
        }

        return $this->render('security/login.html.twig', [
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'last_username' => $authenticationUtils->getLastUsername() ?: ($demo ? $demoEmail : ''),
            'page_title' => 'MisterBin admin',
            'csrf_token_intention' => 'authenticate',
            'target_path' => $this->generateUrl('admin'),
            'username_label' => 'Email',
            'password_label' => 'Mot de passe',
            'username_parameter' => 'email',
            'password_parameter' => 'password',
            'forgot_password_enabled' => true,
            'forgot_password_path' => $this->generateUrl('app_forgot_password'),
            'forgot_password_label' => 'Mot de passe oublié ?',
            'remember_me_enabled' => true,
            'remember_me_label' => 'Rester connecté',
            'sign_in_label' => 'Se connecter',
            'demo' => $demo,
            'demo_email' => $demoEmail,
            'demo_password' => $demoPassword,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
