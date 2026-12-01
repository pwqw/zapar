<?php

namespace App\Features\Auth\Services;

use App\Builders\UserBuilder;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Repositories\ConsentRepository;
use App\Features\Auth\Values\ConsentDraft;
use App\Models\Organization;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Values\CompositeToken;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

class AnonymousSessionService
{
    public const array SUPPORTED_LOCALES = ['en', 'es'];

    public function __construct(
        private readonly AuthenticationService $authenticationService,
        private readonly ConsentService $consentService,
        private readonly ConsentRepository $consentRepository,
        #[Config('koel.misc.allow_anonymous')]
        private readonly bool $allowAnonymous = false,
        #[Config('koel.misc.anonymous_session_lifetime')]
        private readonly int $lifetimeHours = 48,
    ) {}

    public function start(): CompositeToken
    {
        throw_unless($this->allowAnonymous, LogicException::class, 'Anonymous sessions are disabled.');

        $draft = $this->consentService->acceptAsDraft(ConsentSource::ANONYMOUS);

        return DB::transaction(function () use ($draft): CompositeToken {
            $user = $this->createUser();

            $this->consentService->transferDraft($user, $draft);

            return $this->authenticationService->logUserIn($user);
        });
    }

    public function isExpired(User $user): bool
    {
        if (!$this->allowAnonymous) {
            return true;
        }

        if ($user->last_activity_at === null) {
            return false;
        }

        return $user->last_activity_at->lte(now()->subHours(max(1, $this->lifetimeHours)));
    }

    public function touch(User $user): void
    {
        if ($user->last_activity_at !== null && $user->last_activity_at->gt(now()->subMinute())) {
            return;
        }

        $user->forceFill(['last_activity_at' => now()])->saveQuietly();
    }

    public function transferConsentTo(User $user, User $anonymousUser): void
    {
        $draft = $this->draftFor($anonymousUser);

        if ($draft !== null) {
            $this->consentService->transferDraft($user, $draft);
        }

        $this->terminate($anonymousUser);
    }

    public function terminate(User $user): void
    {
        throw_unless($user->isAnonymous(), LogicException::class, 'Only anonymous sessions can be terminated.');

        DB::transaction(static function () use ($user): void {
            $user->tokens()->delete();
            $user->forceDelete();
        });
    }

    public function pruneExpired(): int
    {
        $count = 0;
        $cutoff = now()->subHours(max(1, $this->lifetimeHours));

        User::query()
            ->whereAnonymous()
            ->when($this->allowAnonymous, static fn (UserBuilder $query): UserBuilder => $query->whereNotNull(
                'last_activity_at',
            )->where('last_activity_at', '<=', $cutoff))
            ->chunkById(100, function (Collection $users) use (&$count): void {
                foreach ($users as $user) {
                    $this->terminate($user);
                    $count++;
                }
            });

        return $count;
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => __('auth::anonymous.user_name'),
            'email' => sprintf('anonymous+%s@anonymous.invalid', Str::uuid()),
            'password' => Hash::make(Str::random(64)),
            'organization_id' => Organization::default()->id,
            'is_anonymous' => true,
            'last_activity_at' => now(),
        ]);
    }

    private function draftFor(User $anonymousUser): ?ConsentDraft
    {
        $acceptances = $this->consentRepository->getLatestForUser($anonymousUser);
        $latest = $acceptances->first();

        if ($latest === null) {
            return null;
        }

        return ConsentDraft::make(
            documents: array_values(
                $acceptances->map(static fn (ConsentAcceptance $acceptance) => $acceptance->document)->all(),
            ),
            version: $latest->version,
            fingerprint: $latest->fingerprint,
            acceptedAt: $latest->accepted_at->toImmutable(),
            source: $latest->source,
        );
    }
}
