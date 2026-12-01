<?php

namespace App\Features\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Abilities a feature module needs on a core model, without editing the central policy.
 *
 * A registered ability runs from `Gate::before`, ahead of the core policy:
 *
 *   true   grants the ability and ignores the policy
 *   false  denies the ability and ignores the policy
 *   null   defers to the policy, as does every ability the registry does not know about
 *
 * The callback receives the user followed by the arguments the caller passed to the gate.
 */
final class AbilityRegistry
{
    /** @var array<string, callable> */
    private array $abilities = [];

    private bool $installed = false;

    public function register(string $ability, callable $callback): void
    {
        $this->abilities[$ability] = $callback;
    }

    public function install(): void
    {
        if ($this->installed) {
            return;
        }

        Gate::before($this->resolve(...));

        $this->installed = true;
    }

    /**
     * @param array<mixed> $arguments
     */
    public function resolve(mixed $user, string $ability, array $arguments): ?bool
    {
        $callback = $this->abilities[$ability] ?? null;

        if ($callback === null || !$user instanceof User) {
            return null;
        }

        $result = $callback($user, ...$arguments);

        return is_bool($result) ? $result : null;
    }
}
