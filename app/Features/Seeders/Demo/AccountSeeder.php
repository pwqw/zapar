<?php

namespace App\Features\Seeders\Demo;

use App\Enums\Acl\Role;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\OutputStyle;
use Illuminate\Console\View\Components\Factory;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

final class AccountSeeder
{
    public function run(): void
    {
        $organization = Organization::default();

        foreach (DemoAccounts::accounts() as $account) {
            $role = $this->resolveRole($account['role'], $account['email']);

            /** @var User $user */
            $user = User::query()->firstOrCreate(['email' => $account['email']], [
                'name' => $this->displayName($account),
                'password' => DemoAccounts::PASSWORD,
                'organization_id' => $organization->id,
                'verified' => $account['verified'],
            ]);

            $this->applyPublishingState($user, $account['verified']);
            $user->syncRoles($role);

            if ($role === Role::ADMIN) {
                $organization->claimOwnership($user);
            }
        }
    }

    private function resolveRole(Role $role, string $email): Role
    {
        if ($role->available()) {
            return $role;
        }

        $this->warn(sprintf(
            'The %s role requires a Plus license. The %s account uses the %s role instead.',
            $role->label(),
            $email,
            Role::USER->label(),
        ));

        return Role::USER;
    }

    private function applyPublishingState(User $user, bool $verified): void
    {
        $user->verified = $verified;
        $user->preferences = $user->preferences->set('make_uploads_public', $verified);
        $user->save();
    }

    /**
     * @param array{role: Role, name: string, email: string, verified: bool, artist: bool} $account
     */
    private function displayName(array $account): string
    {
        if ($account['artist']) {
            return $account['name'];
        }

        return match ($account['role']) {
            Role::ADMIN => 'Zapar Admin',
            Role::MANAGER => 'Zapar Manager',
            Role::USER => 'Demo Listener',
            Role::GUEST => 'Demo Guest',
        };
    }

    private function warn(string $message): void
    {
        $output = new OutputStyle(new ArrayInput([]), new ConsoleOutput());
        $components = new Factory($output);

        $components->warn($message);
    }
}
