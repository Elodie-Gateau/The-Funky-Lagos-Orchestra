<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\DatabaseWebTestCase;

/**
 * Protection des routes d'administration : connexion (pare-feu) puis jeton CSRF (AdminCsrfListener).
 */
final class AdminCsrfTest extends DatabaseWebTestCase
{
    // Route admin choisie car {"ids": []} ne modifie aucune donnée.
    private const ADMIN_URL = '/api/admin/tracks/reorder';

    public function testWithoutLoginReturns401(): void
    {
        $this->client->request('POST', self::ADMIN_URL, content: '{"ids": []}');

        // Le pare-feu (priorité 8) bloque avant le contrôle CSRF (priorité 4).
        self::assertResponseStatusCodeSame(401);
    }

    public function testWithoutCsrfTokenReturns403(): void
    {
        $this->loginAsAdmin();

        $this->client->request('POST', self::ADMIN_URL, content: '{"ids": []}');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(
            ['error' => 'Jeton CSRF invalide'],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    public function testWithWrongCsrfTokenReturns403(): void
    {
        $this->loginAsAdmin();

        $this->client->request('POST', self::ADMIN_URL, server: ['HTTP_X_CSRF_TOKEN' => 'faux-jeton'], content: '{"ids": []}');

        self::assertResponseStatusCodeSame(403);
    }

    public function testWithValidCsrfTokenReturns200(): void
    {
        $this->loginAsAdmin();
        $token = $this->fetchCsrfToken();

        // En PHP, l'en-tête X-CSRF-Token s'écrit HTTP_X_CSRF_TOKEN dans le tableau $server.
        $this->client->request('POST', self::ADMIN_URL, server: ['HTTP_X_CSRF_TOKEN' => $token], content: '{"ids": []}');

        self::assertResponseIsSuccessful();
    }

    public function testSafeMethodDoesNotNeedCsrfToken(): void
    {
        $this->loginAsAdmin();

        // Un GET ne modifie rien : pas de jeton demandé. On vérifie juste qu'il ne reçoit pas 403.
        $this->client->request('GET', '/api/albums');

        self::assertResponseIsSuccessful();
    }
}
