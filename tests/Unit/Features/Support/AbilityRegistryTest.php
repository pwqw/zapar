<?php

namespace Tests\Unit\Features\Support;

use App\Features\Support\AbilityRegistry;
use App\Models\Album;
use App\Models\Artist;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class AbilityRegistryTest extends TestCase
{
    #[Test]
    public function grantsARegisteredAbility(): void
    {
        $user = create_user();
        $album = Album::factory()->createOne();

        $this->registry()->register(
            'registryTestGrant',
            static fn (User $candidate, Album $candidateAlbum): bool => (
                $candidate->is($user) && $candidateAlbum->is($album)
            ),
        );

        self::assertTrue($user->can('registryTestGrant', $album));
    }

    #[Test]
    public function deniesARegisteredAbilityThatReturnsFalse(): void
    {
        $user = create_user();
        $artist = Artist::factory()->createOne();

        $this->registry()->register(
            'registryTestDeny',
            static fn (User $candidate, Artist $candidateArtist): bool => false,
        );

        self::assertFalse($user->can('registryTestDeny', $artist));
    }

    #[Test]
    public function defersToThePolicyWhenTheCallbackReturnsNull(): void
    {
        $user = create_user();
        $album = Album::factory()->createOne();

        $this->registry()->register(
            'registryTestAbstain',
            static fn (User $candidate, Album $candidateAlbum): ?bool => null,
        );

        self::assertFalse($user->can('registryTestAbstain', $album));
        self::assertTrue($user->can('access', $album));
    }

    #[Test]
    public function ignoresAbilitiesItDoesNotKnow(): void
    {
        $user = create_user();
        $album = Album::factory()->createOne();

        $this->registry()->register('registryTestKnown', static fn (): bool => true);

        self::assertTrue($user->can('access', $album));
    }

    private function registry(): AbilityRegistry
    {
        $registry = $this->app->make(AbilityRegistry::class);
        $registry->install();

        return $registry;
    }
}
