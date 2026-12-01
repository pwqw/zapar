<?php

namespace Tests\Feature;

use App\Enums\Acl\Role;
use App\Models\User;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_manager;
use function Tests\create_user;

class UserScopedManagementTest extends TestCase
{
    #[Test]
    public function userRoleSeesOnlyAccountsItInvited(): void
    {
        $invitor = create_user();
        $invitor->syncRoles(Role::USER);

        $invited = self::createInvitedUser($invitor);
        $otherManagersUser = self::createInvitedUser(create_user());

        $this
            ->getAs('api/users', $invitor)
            ->assertSuccessful()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => $invited->public_id])
            ->assertJsonMissing(['id' => $otherManagersUser->public_id]);
    }

    #[Test]
    public function adminSeesAllAccountsInTheOrganization(): void
    {
        $admin = create_admin();
        $invited = self::createInvitedUser($admin);
        $another = self::createInvitedUser($admin);

        $this
            ->getAs('api/users', $admin)
            ->assertSuccessful()
            ->assertJsonCount(3)
            ->assertJsonFragment(['id' => $invited->public_id])
            ->assertJsonFragment(['id' => $another->public_id]);
    }

    #[Test]
    public function managerCanUpdateAnInvitedProspectBeforeAcceptance(): void
    {
        $manager = create_manager();
        $prospect = self::createInvitedUser($manager, [
            'invitation_token' => Str::uuid()->toString(),
            'invited_at' => now(),
        ]);

        $this->putAs(
            "api/users/{$prospect->public_id}",
            [
                'name' => 'Steve Harris',
                'email' => $prospect->email,
                'role' => 'user',
            ],
            $manager,
        )->assertSuccessful();

        self::assertSame('Steve Harris', $prospect->refresh()->name);
    }

    #[Test]
    public function managerCannotUpdateAnAccountAfterAcceptance(): void
    {
        $manager = create_manager();
        $account = self::createInvitedUser($manager, ['invitation_accepted_at' => now()]);

        $this->putAs(
            "api/users/{$account->public_id}",
            [
                'name' => 'Steve Harris',
                'email' => $account->email,
                'role' => 'user',
            ],
            $manager,
        )->assertForbidden();

        self::assertNotSame('Steve Harris', $account->refresh()->name);
    }

    #[Test]
    public function managerCannotUpdateAnAccountInvitedByAnotherManager(): void
    {
        $manager = create_manager();
        $otherManagersAccount = self::createInvitedUser(create_manager());

        $this->putAs(
            "api/users/{$otherManagersAccount->public_id}",
            [
                'name' => 'Steve Harris',
                'email' => $otherManagersAccount->email,
                'role' => 'user',
            ],
            $manager,
        )->assertForbidden();
    }

    #[Test]
    public function managerCannotChangeAnotherAccountsEmail(): void
    {
        $manager = create_manager();
        $prospect = self::createInvitedUser($manager);

        $this->putAs(
            "api/users/{$prospect->public_id}",
            [
                'name' => $prospect->name,
                'email' => 'new-email@example.com',
                'role' => 'user',
            ],
            $manager,
        )->assertForbidden();

        self::assertNotSame('new-email@example.com', $prospect->refresh()->email);
    }

    #[Test]
    public function managerCannotChangeAnotherAccountsPassword(): void
    {
        $manager = create_manager();
        $prospect = self::createInvitedUser($manager);

        $this->putAs(
            "api/users/{$prospect->public_id}",
            [
                'name' => $prospect->name,
                'email' => $prospect->email,
                'password' => 'new-password',
                'role' => 'user',
            ],
            $manager,
        )->assertForbidden();
    }

    #[Test]
    public function managerCanSoftDeleteAnInvitedAccountAndItCanNoLongerLogIn(): void
    {
        $manager = create_manager();
        $account = self::createInvitedUser($manager, [
            'email' => 'deleted@example.com',
            'password' => 'secret',
            'invitation_accepted_at' => now(),
        ]);

        $this->deleteAs("api/users/{$account->public_id}", [], $manager)->assertNoContent();

        $this->assertSoftDeleted($account);

        $this->getAs('api/users', $manager)->assertSuccessful()->assertJsonMissing(['id' => $account->public_id]);

        $this->post('api/me', [
            'email' => 'deleted@example.com',
            'password' => 'secret',
        ])->assertUnauthorized();
    }

    #[Test]
    public function managerCannotDeleteAnAccountInvitedByAnotherManager(): void
    {
        $manager = create_manager();
        $otherManagersAccount = self::createInvitedUser(create_manager());

        $this->deleteAs("api/users/{$otherManagersAccount->public_id}", [], $manager)->assertForbidden();

        $this->assertNotSoftDeleted($otherManagersAccount);
    }

    #[Test]
    public function firstSuccessfulLoginRecordsAcceptance(): void
    {
        $user = create_user([
            'email' => 'pending@example.com',
            'password' => 'secret',
            'invitation_accepted_at' => null,
        ]);

        $this->post('api/me', [
            'email' => 'pending@example.com',
            'password' => 'secret',
        ])->assertSuccessful();

        self::assertNotNull($user->refresh()->invitation_accepted_at);
    }

    /** @param array<string, mixed> $attributes */
    private static function createInvitedUser(User $invitor, array $attributes = []): User
    {
        return User::factory()
            ->for($invitor, 'invitedBy')
            ->createOne(['invitation_accepted_at' => null, ...$attributes])
            ->syncRoles(Role::USER);
    }
}
