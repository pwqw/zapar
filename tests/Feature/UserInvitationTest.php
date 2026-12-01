<?php

namespace Tests\Feature;

use App\Enums\Acl\Role;
use App\Http\Resources\UserProspectResource;
use App\Mail\UserInvite;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_guest;
use function Tests\create_manager;
use function Tests\create_user;

class UserInvitationTest extends TestCase
{
    #[Test]
    public function invite(): void
    {
        Mail::fake();

        $this
            ->postAs(
                'api/invitations',
                [
                    'emails' => ['foo@bar.io', 'bar@baz.ai'],
                    'role' => 'admin',
                ],
                create_admin(),
            )
            ->assertSuccessful()
            ->assertJsonStructure([0 => UserProspectResource::JSON_STRUCTURE]);

        Mail::assertQueued(UserInvite::class, 2);
    }

    #[Test]
    public function preventRoleEscalation(): void
    {
        $this
            ->postAs(
                'api/invitations',
                [
                    'emails' => ['foo@bar.io', 'bar@baz.ai'],
                    'role' => 'admin',
                ],
                create_manager(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    #[Test]
    public function cannotInviteNonAvailableRole(): void
    {
        $this
            ->postAs(
                'api/invitations',
                [
                    'emails' => ['foo@bar.io', 'bar@baz.ai'],
                    'role' => 'manager',
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    #[Test]
    public function userWithoutManageUsersAbilityCannotInvite(): void
    {
        Mail::fake();

        $this->postAs(
            'api/invitations',
            [
                'emails' => ['foo@bar.io', 'bar@baz.ai'],
                'role' => 'user',
            ],
            create_guest(),
        )->assertForbidden();

        Mail::assertNothingQueued();
    }

    #[Test]
    public function userRoleCanInviteAccountsAtItsLevel(): void
    {
        Mail::fake();
        $user = create_user();
        $user->syncRoles(Role::USER);

        $this->postAs(
            'api/invitations',
            [
                'emails' => ['foo@bar.io'],
                'role' => 'user',
            ],
            $user,
        )->assertSuccessful();

        Mail::assertQueued(UserInvite::class, 1);
    }

    #[Test]
    public function userRoleCannotInviteHigherRoles(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);

        $this
            ->postAs(
                'api/invitations',
                [
                    'emails' => ['foo@bar.io'],
                    'role' => 'admin',
                ],
                $user,
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    #[Test]
    public function invitationCapIsEnforcedPerInvitor(): void
    {
        Mail::fake();
        $admin = create_admin();

        for ($i = 0; $i < 20; $i++) {
            User::factory()->for($admin, 'invitedBy')->createOne([
                'invitation_token' => Str::uuid()->toString(),
                'invited_at' => now(),
            ]);
        }

        $this
            ->postAs(
                'api/invitations',
                [
                    'emails' => ['extra@bar.io'],
                    'role' => 'user',
                ],
                $admin,
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('emails');

        Mail::assertNothingQueued();
    }

    #[Test]
    public function invitationRequestsAreRateLimited(): void
    {
        Mail::fake();
        $admin = create_admin();

        for ($i = 0; $i < 10; $i++) {
            $this->postAs(
                'api/invitations',
                [
                    'emails' => ["invitee{$i}@bar.io"],
                    'role' => 'user',
                ],
                $admin,
            )->assertSuccessful();
        }

        $this->postAs(
            'api/invitations',
            [
                'emails' => ['blocked@bar.io'],
                'role' => 'user',
            ],
            $admin,
        )->assertTooManyRequests();

        Mail::assertQueued(UserInvite::class, 10);
    }

    #[Test]
    public function managerCannotRevokeAnotherManagersInvitation(): void
    {
        $invitor = create_manager();
        $otherManager = create_manager();
        $prospect = self::createProspectFor($invitor);

        $this->deleteAs('api/invitations', ['email' => $prospect->email], $otherManager)->assertForbidden();

        $this->assertModelExists($prospect);
    }

    #[Test]
    public function getProspect(): void
    {
        $prospect = self::createProspect();

        $this
            ->get("api/invitations?token=$prospect->invitation_token")
            ->assertSuccessful()
            ->assertJsonStructure(UserProspectResource::JSON_STRUCTURE);
    }

    #[Test]
    public function refuseAnInvitationOlderThanAWeek(): void
    {
        $prospect = self::createProspect();
        $prospect->update(['invited_at' => now()->subDays(8)]);

        $this->get("api/invitations?token=$prospect->invitation_token")->assertNotFound();

        $this->post('api/invitations/accept', [
            'token' => $prospect->invitation_token,
            'name' => 'Bruce Dickinson',
            'password' => 'SuperSecretPassword',
            'accept_terms' => true,
            'accept_privacy' => true,
        ])->assertNotFound();

        self::assertTrue($prospect->refresh()->is_prospect);
    }

    #[Test]
    public function revoke(): void
    {
        $prospect = self::createProspect();

        $this->deleteAs('api/invitations', ['email' => $prospect->email], create_admin())->assertSuccessful();

        $this->assertModelMissing($prospect);
    }

    #[Test]
    public function userWithoutManageUsersAbilityCannotRevoke(): void
    {
        $prospect = self::createProspect();

        $this->deleteAs('api/invitations', ['email' => $prospect->email], create_guest())->assertForbidden();

        $this->assertModelExists($prospect);
    }

    #[Test]
    public function cannotRevokeInvitationOfAnotherOrganization(): void
    {
        $prospect = User::factory()->prospect()->for(Organization::factory()->createOne())->createOne();

        $this->deleteAs('api/invitations', ['email' => $prospect->email], create_admin())->assertUnprocessable();

        $this->assertModelExists($prospect);
    }

    #[Test]
    public function accept(): void
    {
        Setting::set('legal_terms_url', '/terms');
        Setting::set('legal_privacy_url', '/privacy');

        $prospect = self::createProspect();

        $this
            ->post('api/invitations/accept', [
                'token' => $prospect->invitation_token,
                'name' => 'Bruce Dickinson',
                'password' => 'SuperSecretPassword',
                'accept_terms' => true,
                'accept_privacy' => true,
            ])
            ->assertSuccessful()
            ->assertJsonStructure(['token', 'audio-token']);

        $prospect->refresh();

        self::assertFalse($prospect->is_prospect);
    }

    private static function createProspect(): User
    {
        return self::createProspectFor(create_admin());
    }

    private static function createProspectFor(User $invitor): User
    {
        return User::factory()->for($invitor, 'invitedBy')->createOne([
            'invitation_token' => Str::uuid()->toString(),
            'invited_at' => now(),
        ]);
    }
}
