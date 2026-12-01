<?php

namespace App\Seo\Resources;

use App\Repositories\AlbumRepository;
use App\Seo\Contracts\ResolvesPublicResource;
use Illuminate\Database\Eloquent\Model;

final readonly class AlbumResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private AlbumRepository $albumRepository,
    ) {}

    public function findPublic(string $id): ?Model
    {
        if (!$this->albumRepository->hasPublicSongs($id)) {
            return null;
        }

        return $this->albumRepository->findOneBy(['id' => $id]);
    }

    public function resourceType(): string
    {
        return 'album';
    }
}
