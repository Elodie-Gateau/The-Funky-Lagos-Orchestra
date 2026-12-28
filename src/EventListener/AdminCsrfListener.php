<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[AsEventListener(priority: 4)]
final class AdminCsrfListener
{
    public const TOKEN_ID = 'admin_api';

    public function __construct(
        private readonly CsrfTokenManagerInterface $csrfTokenManager
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        // Les sous-requêtes internes de Symfony ne viennent pas du navigateur
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        // getPathInfo() commence toujours par « / »
        if ($request->isMethodSafe() || !str_starts_with($request->getPathInfo(), '/api/admin/')) {
            return;
        }

        $token = new CsrfToken(self::TOKEN_ID, $request->headers->get('X-CSRF-Token'));

        if (!$this->csrfTokenManager->isTokenValid($token)) {
            $event->setResponse(new JsonResponse(['error' => 'Jeton CSRF invalide'], Response::HTTP_FORBIDDEN));
        }
    }
}
