<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\TrackRepository;
use App\Repository\MusicianRepository;

class RichSnippetService
{
    private const SITE_URL = 'https://thefunkylagosorchestra.com';

    public function __construct(
        private readonly TrackRepository $trackRepository,
        private readonly MusicianRepository $musicianRepository
    ) {}

    public function build(): string
    {
        $tracks = $this->trackRepository->findBy([], ['Added_at' => 'ASC']);
        $musicians = $this->musicianRepository->findAll();

        return json_encode(
            $this->buildJsonLd($tracks, $musicians),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    private function buildJsonLd(array $tracks, array $musicians): array
    {
        $members = [];
        foreach ($musicians as $musician) {
            $members[] = [
                'name' => $musician->getFirstName() . ' ' . $musician->getLastname(),
                'role' => $musician->getInstrument(),
            ];
        }

        $musicGroup = [
            '@type'        => 'MusicGroup',
            '@id'          => self::SITE_URL . '/#flo',
            'name'         => 'The Funky Lagos Orchestra',
            'genre'        => ['Afrobeat', 'Afrofunk'],
            'foundingDate' => '2026',
            'url'          => self::SITE_URL,
            'sameAs'       => [],
            'member'       => array_map(
                static fn(array $m) => [
                    '@type'    => 'Role',
                    'roleName' => $m['role'],
                    'member'   => ['@type' => 'Person', 'name' => $m['name']],
                ],
                $members
            ),
        ];

        $recordings = array_map(
            fn($track) => [
                '@type'         => 'MusicRecording',
                'name'          => $track->getTitle(),
                'byArtist'      => ['@id' => self::SITE_URL . '/#flo'],
                'duration'      => $this->toIso8601Duration((int) $track->getDuration()),
                'datePublished' => $track->getAddedAt()?->format('Y-m-d'),
                'inAlbum'       => ['@type' => 'MusicAlbum', 'name' => $track->getAlbum()],
            ],
            $tracks
        );

        return [
            '@context' => 'https://schema.org',
            '@graph'   => [$musicGroup, ...$recordings],
        ];
    }

    private function toIso8601Duration(int $seconds): string
    {
        return sprintf('PT%dM%dS', intdiv($seconds, 60), $seconds % 60);
    }
}
