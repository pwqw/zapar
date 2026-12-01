<?php

namespace App\Features\Encyclopedia\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $entity_type
 * @property string $entity_id
 * @property string $entity_name
 * @property string $text
 * @property ?string $source_url
 * @property string $provider
 * @property ?string $image_file
 * @property ?array<int, array{title: string, duration: int|null}> $tracks
 * @property Carbon $fetched_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Guarded(['id'])]
class EncyclopediaEntry extends Model
{
    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'tracks' => 'array',
            'fetched_at' => 'datetime',
        ];
    }
}
