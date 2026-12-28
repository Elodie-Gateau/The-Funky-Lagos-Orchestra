<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests fonctionnels qui utilisent la base de données.
 *
 * Chaque test tourne dans une transaction annulée à la fin (rollback) :
 * la base funky_lagos_orchestra_test redevient vide après chaque test.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Par défaut, Symfony redémarre le noyau entre deux requêtes du même test.
        // La connexion à la base changerait et ne verrait plus la transaction ouverte ci-dessous.
        $this->client->disableReboot();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    /** Crée un administrateur et le connecte, sans passer par le formulaire de connexion. */
    protected function loginAsAdmin(): User
    {
        $admin = new User();
        $admin->setEmail('admin@test.local');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('inutile-car-loginUser-ne-verifie-pas-le-mot-de-passe');
        $admin->setName('Admin');
        $admin->setSurname('Test');

        $this->em->persist($admin);
        $this->em->flush();

        $this->client->loginUser($admin);

        return $admin;
    }

    /** Récupère le jeton CSRF comme le fait le front : via GET /api/me. */
    protected function fetchCsrfToken(): string
    {
        $this->client->request('GET', '/api/me');
        self::assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);
        self::assertNotEmpty($data['csrfToken'] ?? null, '/api/me doit renvoyer csrfToken');

        return $data['csrfToken'];
    }
}
