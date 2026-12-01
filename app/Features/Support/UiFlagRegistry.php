<?php

namespace App\Features\Support;

use App\Features\Support\Enums\UiSurface;

/**
 * Commercial UI surfaces a feature module hides, without editing the components that render them.
 *
 * Every surface is visible by default, matching upstream. Reloading the page picks the overrides
 * up again from the initial data payload, so a module only states what it wants hidden.
 */
final class UiFlagRegistry
{
    /** @var array<string, bool> */
    private array $flags = [];

    public function register(UiSurface $surface, bool $visible): void
    {
        $this->flags[$surface->value] = $visible;
    }

    public function isVisible(UiSurface $surface): bool
    {
        return $this->flags[$surface->value] ?? true;
    }

    /**
     * @return array<string, bool>
     */
    public function all(): array
    {
        return $this->flags;
    }
}
