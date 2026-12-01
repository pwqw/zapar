<?php

namespace App\Seo\Contracts;

use Illuminate\Database\Eloquent\Model;

interface ResolvesPublicResource
{
    public function findPublic(string $id): ?Model;

    public function resourceType(): string;
}
