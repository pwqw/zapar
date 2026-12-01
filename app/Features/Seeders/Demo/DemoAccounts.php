<?php

namespace App\Features\Seeders\Demo;

use App\Enums\Acl\Role;

final class DemoAccounts
{
    public const string PASSWORD = 'zapar-demo';

    public const int ALBUM_YEAR = 2024;

    /**
     * @var list<array{
     *     name: string,
     *     email: string,
     *     verified: bool,
     *     album: array{
     *         name: string,
     *         genre: ?string,
     *         songs: list<array{title: string, slug: string}>
     *     },
     *     radio: array{name: string, url: string},
     *     podcast: array{
     *         title: string,
     *         description: string,
     *         url: string,
     *         episodes: list<array{title: string, slug: string}>
     *     }
     * }>
     */
    private const array ARTISTS = [
        [
            'name' => 'Aurora Vale',
            'email' => 'aurora@zapar.test',
            'verified' => true,
            'album' => [
                'name' => 'Night Bloom',
                'genre' => 'Rock',
                'songs' => [
                    ['title' => 'First Light', 'slug' => 'first-light'],
                    ['title' => 'Paper Moons', 'slug' => 'paper-moons'],
                    ['title' => 'Afterglow', 'slug' => 'afterglow'],
                ],
            ],
            'radio' => [
                'name' => 'Aurora Vale Radio',
                'url' => 'https://ice1.somafm.com/groovesalad-128-mp3',
            ],
            'podcast' => [
                'title' => 'Aurora Vale Podcast',
                'description' => 'A demo podcast hosted by Aurora Vale.',
                'url' => 'https://feeds.zapar.test/aurora-vale.xml',
                'episodes' => [
                    ['title' => 'First Light Sessions', 'slug' => 'first-light-sessions'],
                    ['title' => 'Afterglow Notes', 'slug' => 'afterglow-notes'],
                ],
            ],
        ],
        [
            'name' => 'Los Tambores',
            'email' => 'tambores@zapar.test',
            'verified' => false,
            'album' => [
                'name' => '',
                'genre' => 'Pop',
                'songs' => [
                    ['title' => 'Cumbia del Sur', 'slug' => 'cumbia-del-sur'],
                    ['title' => 'Ritmo Nuevo', 'slug' => 'ritmo-nuevo'],
                    ['title' => 'Tambor Abierto', 'slug' => 'tambor-abierto'],
                ],
            ],
            'radio' => [
                'name' => 'Los Tambores Radio',
                'url' => 'https://ice1.somafm.com/lush-128-mp3',
            ],
            'podcast' => [
                'title' => 'Los Tambores Podcast',
                'description' => 'A demo podcast hosted by Los Tambores.',
                'url' => 'https://feeds.zapar.test/los-tambores.xml',
                'episodes' => [
                    ['title' => 'Ritmo Abierto', 'slug' => 'ritmo-abierto'],
                    ['title' => 'Voces del Sur', 'slug' => 'voces-del-sur'],
                ],
            ],
        ],
        [
            'name' => 'Neon Harbor',
            'email' => 'neon@zapar.test',
            'verified' => false,
            'album' => [
                'name' => '',
                'genre' => null,
                'songs' => [
                    ['title' => 'Static Sea', 'slug' => 'static-sea'],
                    ['title' => 'Glass Signals', 'slug' => 'glass-signals'],
                    ['title' => 'Low Tide', 'slug' => 'low-tide'],
                ],
            ],
            'radio' => [
                'name' => 'Neon Harbor Radio',
                'url' => 'https://ice1.somafm.com/indiepop-128-mp3',
            ],
            'podcast' => [
                'title' => 'Neon Harbor Podcast',
                'description' => 'A demo podcast hosted by Neon Harbor.',
                'url' => 'https://feeds.zapar.test/neon-harbor.xml',
                'episodes' => [
                    ['title' => 'Signals from the Harbor', 'slug' => 'signals-from-the-harbor'],
                    ['title' => 'Low Tide Conversations', 'slug' => 'low-tide-conversations'],
                ],
            ],
        ],
        [
            'name' => 'Silvia Cruz',
            'email' => 'silvia@zapar.test',
            'verified' => false,
            'album' => [
                'name' => '',
                'genre' => 'Pop',
                'songs' => [
                    ['title' => 'Carta Abierta', 'slug' => 'carta-abierta'],
                    ['title' => 'Ventana', 'slug' => 'ventana'],
                    ['title' => 'Madrugada', 'slug' => 'madrugada'],
                ],
            ],
            'radio' => [
                'name' => 'Silvia Cruz Radio',
                'url' => 'https://ice1.somafm.com/u80s-128-mp3',
            ],
            'podcast' => [
                'title' => 'Silvia Cruz Podcast',
                'description' => 'A demo podcast hosted by Silvia Cruz.',
                'url' => 'https://feeds.zapar.test/silvia-cruz.xml',
                'episodes' => [
                    ['title' => 'Carta Sonora', 'slug' => 'carta-sonora'],
                    ['title' => 'Madrugada en Vivo', 'slug' => 'madrugada-en-vivo'],
                ],
            ],
        ],
    ];

    /**
     * @return list<array{role: Role, name: string, email: string, verified: bool, artist: bool}>
     */
    public static function accounts(): array
    {
        $coreAccounts = [
            [
                'role' => Role::ADMIN,
                'name' => 'Admin',
                'email' => 'admin@zapar.test',
                'verified' => true,
                'artist' => false,
            ],
            [
                'role' => Role::MANAGER,
                'name' => 'Manager',
                'email' => 'manager@zapar.test',
                'verified' => false,
                'artist' => false,
            ],
            [
                'role' => Role::USER,
                'name' => 'User',
                'email' => 'user@zapar.test',
                'verified' => false,
                'artist' => false,
            ],
            [
                'role' => Role::GUEST,
                'name' => 'Guest',
                'email' => 'guest@zapar.test',
                'verified' => false,
                'artist' => false,
            ],
        ];

        $artistAccounts = array_map(static fn (array $artist): array => [
            'role' => Role::USER,
            'name' => $artist['name'],
            'email' => $artist['email'],
            'verified' => $artist['verified'],
            'artist' => true,
        ], self::artists());

        return [...$coreAccounts, ...$artistAccounts];
    }

    /**
     * @return list<array{
     *     name: string,
     *     email: string,
     *     verified: bool,
     *     album: array{
     *         name: string,
     *         genre: ?string,
     *         songs: list<array{title: string, slug: string}>
     *     },
     *     radio: array{name: string, url: string},
     *     podcast: array{
     *         title: string,
     *         description: string,
     *         url: string,
     *         episodes: list<array{title: string, slug: string}>
     *     }
     * }>
     */
    public static function artists(): array
    {
        return self::ARTISTS;
    }

    /**
     * @return list<string>
     */
    public static function audioSlugs(): array
    {
        $slugs = [];

        foreach (self::artists() as $artist) {
            foreach ($artist['album']['songs'] as $song) {
                $slugs[] = $song['slug'];
            }

            foreach ($artist['podcast']['episodes'] as $episode) {
                $slugs[] = $episode['slug'];
            }
        }

        return $slugs;
    }

    public static function songPath(string $slug): string
    {
        return sprintf('songs/demo-%s.mp3', $slug);
    }
}
