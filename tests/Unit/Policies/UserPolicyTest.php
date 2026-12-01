<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_guest;
use function Tests\create_manager;
use function Tests\create_user;

class UserPolicyTest extends TestCase
{
    #[Test]
    public function cannotEmbedAnotherUsersFavorites(): void
    {
        self::assertFalse(app(UserPolicy::class)->embed(create_user(), create_user()));
    }

    #[Test]
    public function onlyAdminCanVerifyUsers(): void
    {
        $policy = app(UserPolicy::class);

        self::assertTrue($policy->verify(create_admin()));
        self::assertFalse($policy->verify(create_manager()));
        self::assertFalse($policy->verify(create_user()));
    }

    #[Test]
    public function userWithManageUsersAbilityCanManagePeersTheyInvitedBeforeAcceptance(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $peer = User::factory()->for($user, 'invitedBy')->createOne(['invitation_accepted_at' => null]);

        $policy = app(UserPolicy::class);

        self::assertTrue($policy->manage($user));
        self::assertTrue($policy->update($user, $peer));
        self::assertTrue($policy->destroy($user, $peer));
    }

    #[Test]
    public function userWithManageUsersAbilityCannotManageUsersTheyDidNotInvite(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $peer = create_user();

        $policy = app(UserPolicy::class);

        self::assertFalse($policy->update($user, $peer));
        self::assertFalse($policy->destroy($user, $peer));
    }

    #[Test]
    public function userWithManageUsersAbilityCannotUpdateUsersAfterAcceptance(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $peer = User::factory()->for($user, 'invitedBy')->createOne(['invitation_accepted_at' => now()]);

        self::assertFalse(app(UserPolicy::class)->update($user, $peer));
    }

    #[Test]
    public function userWithManageUsersAbilityCannotManageHigherRoles(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);

        $manager = User::factory()
            ->manager()
            ->for($user, 'invitedBy')
            ->createOne([
                'invitation_accepted_at' => null,
            ]);

        $admin = User::factory()
            ->admin()
            ->for($user, 'invitedBy')
            ->createOne([
                'invitation_accepted_at' => null,
            ]);

        $policy = app(UserPolicy::class);

        self::assertFalse($policy->update($user, $manager));
        self::assertFalse($policy->destroy($user, $admin));
    }

    #[Test]
    public function userWithoutManageUsersAbilityCannotManageAnyone(): void
    {
        $guest = create_guest();
        $peer = create_user();

        $policy = app(UserPolicy::class);

        self::assertFalse($policy->manage($guest));
        self::assertFalse($policy->update($guest, $peer));
        self::assertFalse($policy->destroy($guest, $peer));
    }
}
