<?php

namespace App\Seo\Resources;

use App\Repositories\ArtistRepository;
use App\Seo\Contracts\ResolvesPublicResource;
use Illuminate\Database\Eloquent\Model;

final readonly class ArtistResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private ArtistRepository $artistRepository,
    ) {}

    public function findPublic(string $id): ?Model
    {
        if (!$this->artistRepository->hasPublicSongs($id)) {
            return null;
        }

        return $this->artistRepository->findOneBy(['id' => $id]);
    }

    public function resourceType(): string
    {
        return 'artist';
    }
}
