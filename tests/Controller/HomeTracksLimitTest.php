<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Album;
use App\Entity\Track;
use App\Tests\DatabaseWebTestCase;

/**
 * Règle des 6 morceaux en page d'accueil, de bout en bout :
 * connexion, jeton CSRF, contrôleur, service et base MySQL de test.
 */
final class HomeTracksLimitTest extends DatabaseWebTestCase
{
    public function testSeventhTrackCannotBeMadeVisible(): void
    {
        $this->loginAsAdmin();
        $album = $this->createAlbum();

        for ($i = 1; $i <= 6; ++$i) {
            $this->createTrack($album, "Morceau visible $i", visible: true, homePosition: $i);
        }
        $seventh = $this->createTrack($album, 'Septième morceau', visible: false);

        $token = $this->fetchCsrfToken();
        $this->client->request('PATCH', "/api/admin/track/{$seventh->getId()}/visibility", server: ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(400);
        $this->em->clear();
        self::assertFalse($this->em->find(Track::class, $seventh->getId())->isVisible());
    }

    public function testSixthTrackCanBeMadeVisible(): void
    {
        $this->loginAsAdmin();
        $album = $this->createAlbum();

        for ($i = 1; $i <= 5; ++$i) {
            $this->createTrack($album, "Morceau visible $i", visible: true, homePosition: $i);
        }
        $sixth = $this->createTrack($album, 'Sixième morceau', visible: false);

        $token = $this->fetchCsrfToken();
        $this->client->request('PATCH', "/api/admin/track/{$sixth->getId()}/visibility", server: ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseIsSuccessful();
        $this->em->clear();
        $reloaded = $this->em->find(Track::class, $sixth->getId());
        self::assertTrue($reloaded->isVisible());
        self::assertSame(6, $reloaded->getHomePosition());
    }

    private function createAlbum(): Album
    {
        $album = new Album();
        $album->setName('Album de test');
        $album->setYear(2024);
        $album->setCover('cover.jpg');
        $this->em->persist($album);

        return $album;
    }

    private function createTrack(Album $album, string $title, bool $visible, ?int $homePosition = null): Track
    {
        $track = new Track();
        $track->setTitle($title);
        $track->setAudioFile(md5($title).'.mp3');
        $track->setDuration('3:30');
        $track->setArtist('The Funky Lagos Orchestra');
        $track->setAlbum($album);
        $track->setVisibility($visible);
        $track->setHomePosition($homePosition);
        $this->em->persist($track);
        $this->em->flush();

        return $track;
    }
}
