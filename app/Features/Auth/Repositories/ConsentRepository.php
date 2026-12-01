<?php

namespace App\Features\Auth\Repositories;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsentRepository
{
    /** @return Collection<int, ConsentAcceptance> */
    public function getForUser(User $user): Collection
    {
        return ConsentAcceptance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('accepted_at')
            ->orderByDesc('id')
            ->get();
    }

    public function hasAnyForUser(User $user): bool
    {
        return ConsentAcceptance::query()->where('user_id', $user->id)->exists();
    }

    public function existsWithFingerprint(User $user, ConsentDocument $document, string $fingerprint): bool
    {
        return ConsentAcceptance::query()
            ->where('user_id', $user->id)
            ->where('document', $document)
            ->where('fingerprint', $fingerprint)
            ->exists();
    }

    /** @return Collection<int, ConsentAcceptance> */
    public function getLatestForUser(User $user): Collection
    {
        $acceptances = $this->getForUser($user);
        $fingerprint = $acceptances->first()?->fingerprint;

        return $fingerprint === null ? $acceptances : $acceptances->where('fingerprint', $fingerprint)->values();
    }

    /** @return LengthAwarePaginator<int, ConsentAcceptance> */
    public function paginateAcceptances(?string $email, int $perPage = 20): LengthAwarePaginator
    {
        return ConsentAcceptance::query()
            ->with('user')
            ->whereHas('user', static fn (Builder $userQuery): Builder => $userQuery->where('is_anonymous', false))
            ->when($email, static fn (Builder $query): Builder => $query->whereHas('user', static fn (Builder $userQuery): Builder => $userQuery->where(
                'email',
                'like',
                '%' . $email . '%',
            )))
            ->orderByDesc('accepted_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
