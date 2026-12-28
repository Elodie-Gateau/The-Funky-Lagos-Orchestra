<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Formulaire de contact : POST /api/email.
 * Aucun vrai e-mail n'est envoyé (MAILER_DSN=null://null), mais Symfony garde une trace de l'envoi.
 */
final class ContactControllerTest extends WebTestCase
{
    public function testValidMessageSendsEmail(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/email', content: json_encode([
            'name'    => 'Fela Kuti',
            'from'    => 'fela@example.com',
            'subject' => 'Demande de concert',
            'message' => 'Bonjour, seriez-vous disponibles en juin ?',
        ]));

        self::assertResponseIsSuccessful();
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertEmailHeaderSame($email, 'Reply-To', 'fela@example.com');
        self::assertEmailTextBodyContains($email, 'seriez-vous disponibles en juin');
    }

    public function testInvalidMessageReturns422WithErrors(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/email', content: json_encode([
            'name'    => 'Fela Kuti',
            'from'    => 'pas-un-email',
            'subject' => 'Demande de concert',
            'message' => 'Trop court',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertEmailCount(0);

        $errors = json_decode($client->getResponse()->getContent(), true)['errors'];
        self::assertSame('Adresse email invalide', $errors['from']);
        self::assertArrayNotHasKey('name', $errors);
    }

    public function testHeaderInjectionInEmailIsRejected(): void
    {
        $client = static::createClient();

        // Un retour à la ligne dans l'adresse permettrait d'ajouter des en-têtes au mail (injection).
        $client->request('POST', '/api/email', content: json_encode([
            'name'    => 'Fela Kuti',
            'from'    => "fela@example.com\r\nBcc: spam@example.com",
            'subject' => 'Demande de concert',
            'message' => 'Bonjour, seriez-vous disponibles en juin ?',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertEmailCount(0);
    }
}
