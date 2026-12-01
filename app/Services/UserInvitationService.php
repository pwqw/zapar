<?php

namespace App\Services;

use App\Enums\Acl\Role;
use App\Exceptions\InvitationNotFoundException;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Services\ConsentService;
use App\Helpers\Uuid;
use App\Mail\UserInvite;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class UserInvitationService
{
    private const int MAX_PENDING_INVITATIONS = 20;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ConsentService $consentService,
    ) {}

    /** @return Collection<array-key, User> */
    public function invite(array $emails, Role $role, User $invitor): Collection
    {
        $role->assertAvailable();
        $this->assertPendingInvitationLimit($emails, $invitor);

        return DB::transaction(function () use ($emails, $role, $invitor) {
            return collect($emails)->map(fn ($email) => $this->inviteOne($email, $role, $invitor));
        });
    }

    public function getUserProspectByToken(#[SensitiveParameter] string $token): User
    {
        return User::query()
            ->where('invitation_token', $token)
            ->where('invited_at', '>=', now()->subDays(User::INVITATION_LIFETIME_DAYS))
            ->firstOr(static function (): never {
                throw new InvitationNotFoundException();
            });
    }

    public function findProspectByEmail(string $email): User
    {
        $user = $this->userRepository->findOneByEmail($email);
        throw_unless($user?->is_prospect, new InvitationNotFoundException());

        return $user;
    }

    public function revoke(User $prospect): void
    {
        throw_unless($prospect->is_prospect, new InvitationNotFoundException());
        $prospect->forceDelete();
    }

    private function assertPendingInvitationLimit(array $emails, User $invitor): void
    {
        $pendingInvitations = $this->userRepository->countPendingInvitationsBy($invitor);

        throw_if(
            ($pendingInvitations + count($emails)) > self::MAX_PENDING_INVITATIONS,
            ValidationException::withMessages([
                'emails' => __('app.too_many_pending_invitations', ['max' => self::MAX_PENDING_INVITATIONS]),
            ]),
        );
    }

    private function inviteOne(string $email, Role $role, User $invitor): User
    {
        $role->assertAvailable();

        /** @var User $invitee */
        $invitee = $invitor
            ->organization
            ->users()
            ->create([
                'name' => '',
                'email' => $email,
                'password' => '',
                'invited_by_id' => $invitor->id,
                'invitation_token' => Uuid::generate(),
                'invited_at' => now(),
            ]);

        $invitee->syncRoles($role);

        Mail::to($email)->queue(new UserInvite($invitee));

        return $invitee;
    }

    public function accept(
        #[SensitiveParameter]
        string $token,
        string $name,
        #[SensitiveParameter]
        ?string $password,
    ): User {
        return DB::transaction(function () use ($token, $name, $password): User {
            $user = $this->getUserProspectByToken($token);

            $this->consentService->assertConfigured();

            $user->update(attributes: [
                'name' => $name,
                'password' => $password,
                'invitation_token' => null,
                'invitation_accepted_at' => now(),
            ]);

            $this->consentService->recordAcceptance($user, ConsentSource::INVITATION);

            return $user;
        });
    }
}
