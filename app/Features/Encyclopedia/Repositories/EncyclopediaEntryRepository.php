<?php

namespace App\Features\Encyclopedia\Repositories;

use App\Features\Encyclopedia\Enums\EntityType;
use App\Features\Encyclopedia\Models\EncyclopediaEntry;

class EncyclopediaEntryRepository
{
    public function findFor(EntityType $entityType, string $entityId): ?EncyclopediaEntry
    {
        return EncyclopediaEntry::query()
            ->where('entity_type', $entityType->value)
            ->where('entity_id', $entityId)
            ->first();
    }
}
