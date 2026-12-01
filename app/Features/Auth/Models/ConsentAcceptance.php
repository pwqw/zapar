<?php

namespace App\Features\Auth\Models;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property ConsentDocument $document
 * @property ?string $version
 * @property string $fingerprint
 * @property ConsentSource $source
 * @property Carbon $accepted_at
 * @property User $user
 */
#[Guarded(['id'])]
class ConsentAcceptance extends Model
{
    public $timestamps = false;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'document' => ConsentDocument::class,
            'source' => ConsentSource::class,
            'accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
