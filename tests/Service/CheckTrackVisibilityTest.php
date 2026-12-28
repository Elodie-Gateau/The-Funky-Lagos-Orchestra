<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Track;
use App\Repository\TrackRepository;
use App\Service\CheckTrackVisibility;
use PHPUnit\Framework\TestCase;

/**
 * Test unitaire de la règle « 6 morceaux maximum en page d'accueil ».
 * Pas de base de données : le repository est remplacé par un bouchon (stub), comme avec Mockito.
 */
final class CheckTrackVisibilityTest extends TestCase
{
    public function testAcceptsWhenFewerThanSixTracksAreVisible(): void
    {
        $service = $this->serviceWithVisibleCount(5);

        self::assertSame([], $service->checkVisibility(new Track()));
    }

    public function testRejectsSeventhTrack(): void
    {
        $service = $this->serviceWithVisibleCount(6);

        $result = $service->checkVisibility(new Track());

        self::assertArrayHasKey('error', $result);
        self::assertStringContainsString('plus de 6 morceaux', $result['error']);
    }

    public function testAcceptsTrackAlreadyCountedAmongTheSix(): void
    {
        // Le morceau est déjà visible : il fait partie des 6, il ne compte pas en plus.
        $track = $this->createStub(Track::class);
        $track->method('getId')->willReturn(42);
        $track->method('isVisible')->willReturn(true);

        $service = $this->serviceWithVisibleCount(6);

        self::assertSame([], $service->checkVisibility($track));
    }

    private function serviceWithVisibleCount(int $visibleCount): CheckTrackVisibility
    {
        $repository = $this->createStub(TrackRepository::class);
        $repository->method('count')->willReturn($visibleCount);

        return new CheckTrackVisibility($repository);
    }
}
