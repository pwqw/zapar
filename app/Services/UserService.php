<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Auth\TokenManager;
use App\Services\Image\ImageStorage;
use App\Values\ImageWritingConfig;
use App\Values\User\AvatarUpdateData;
use App\Values\User\UserCreateData;
use App\Values\User\UserPreferences;
use App\Values\User\UserUpdateData;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

class UserService
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly ImageStorage $imageStorage,
        private readonly OrganizationService $organizationService,
        private readonly EmailChangeService $emailChangeService,
        private readonly SecurityNoticeService $securityNoticeService,
        private readonly TokenManager $tokenManager,
        private readonly UserProspectGuard $prospectGuard,
    ) {}

    public function createUser(UserCreateData $dto, ?Organization $organization = null, ?User $invitedBy = null): User
    {
        $dto->role->assertAvailable();

        $organization ??= $this->organizationService->getCurrentOrganization();
        $data = $dto->toArray();
        $data['avatar'] = $dto->avatar ? $this->maybeStoreAvatar($dto->avatar) : null;
        $data['avatar_source'] = match (true) {
            !$dto->avatar => null,
            $dto->ssoProvider === 'Google' => User::AVATAR_SOURCE_GOOGLE,
            default => User::AVATAR_SOURCE_MANUAL,
        };
        $data['invited_by_id'] = $invitedBy?->id;

        /** @var User $user */
        $user = $organization->users()->create($data);

        $organization->claimOwnership($user);

        return $user->syncRoles($dto->role);
    }

    public function changePassword(User $user, #[SensitiveParameter] string $newPassword): void
    {
        $user->password = $newPassword;
        $user->save();

        $this->securityNoticeService->notifyPasswordChanged($user);
    }

    public function updateUser(User $user, UserUpdateData $dto): User
    {
        $previousEmail = $user->email;

        $this->applyUpdate($user, $dto, keepCurrentEmail: false);

        if ($user->wasChanged('password')) {
            $this->tokenManager->destroyTokens($user);
        }

        if ($user->email !== $previousEmail) {
            $this->emailChangeService->notifyChange($user, $previousEmail);
        }

        return $user->refresh(); // make sure the roles and permissions are refreshed
    }

    public function updateOwnProfile(User $user, UserUpdateData $dto): User
    {
        $emailChangeRequiresConfirmation = $this->emailChangeService->requiresConfirmation($user, $dto->email);

        $this->applyUpdate($user, $dto, keepCurrentEmail: $emailChangeRequiresConfirmation);

        if ($emailChangeRequiresConfirmation) {
            $this->emailChangeService->requestChange($user, $dto->email);
        }

        return $user->refresh(); // make sure the roles and permissions are refreshed
    }

    private function applyUpdate(User $user, UserUpdateData $dto, bool $keepCurrentEmail): void
    {
        $this->prospectGuard->assertProspectSensitiveFieldsAreUnchanged($user, $dto);
        $dto->role?->assertAvailable();

        $data = [
            'name' => $dto->name,
            'email' => $dto->email,
            'password' => $dto->password ?? $user->password,
        ];

        if ($dto->verified !== null) {
            $data['verified'] = $dto->verified;
        }

        $data = $this->withAvatarData($data, $dto->avatar);

        if ($user->sso_provider) {
            Arr::forget($data, 'email');
        }

        if ($user->sso_provider === 'Reverse Proxy') {
            Arr::forget($data, 'password');
        }

        if ($keepCurrentEmail) {
            Arr::forget($data, 'email');
        }

        $user->update($data);

        if ($user->wasChanged('password')) {
            $this->securityNoticeService->notifyPasswordChanged($user);
        }

        if ($dto->role && $user->role !== $dto->role) {
            $user->syncRoles($dto->role);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function withAvatarData(array $data, ?AvatarUpdateData $avatar): array
    {
        if ($avatar === null) {
            return $data;
        }

        $avatarFields = $avatar->image
            ? ['avatar' => $this->maybeStoreAvatar($avatar->image), 'avatar_source' => User::AVATAR_SOURCE_MANUAL]
            : ['avatar' => null, 'avatar_source' => null];

        return [...$data, ...$avatarFields];
    }

    /**
     * @param string $avatar Either the URL of the avatar or image data
     */
    private function maybeStoreAvatar(string $avatar): string
    {
        if (Str::startsWith($avatar, ['http://', 'https://'])) {
            return $avatar;
        }

        return basename($this->imageStorage->storeImage($avatar, ImageWritingConfig::make(maxWidth: 480)));
    }

    public function deleteUser(User $user): void
    {
        $this->tokenManager->destroyTokens($user);
        $user->delete();
    }

    public function savePreference(User $user, string $key, mixed $value): void
    {
        $this->updatePreferences($user, static fn (UserPreferences $preferences): UserPreferences => $preferences->set(
            $key,
            $value,
        ));
    }

    /** @param Closure(UserPreferences): UserPreferences $changePreferences */
    public function updatePreferences(User $user, Closure $changePreferences): void
    {
        $user->preferences = DB::transaction(function () use ($user, $changePreferences): UserPreferences {
            $lockedUser = $this->repository->getOneLockedForUpdate($user->id);
            $lockedUser->preferences = $changePreferences($lockedUser->preferences);
            $lockedUser->save();

            return $lockedUser->preferences;
        }, attempts: 3);

        $user->syncOriginalAttribute('preferences');
    }
}
