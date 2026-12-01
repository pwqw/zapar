<?php

namespace App\Seo\Resources;

use App\Repositories\SongRepository;
use App\Seo\Contracts\ResolvesPublicResource;
use Illuminate\Database\Eloquent\Model;

final readonly class SongResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private SongRepository $songRepository,
    ) {}

    public function findPublic(string $id): ?Model
    {
        return $this->songRepository->findPublic($id);
    }

    public function resourceType(): string
    {
        return 'song';
    }
}
