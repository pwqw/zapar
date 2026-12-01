<?php

namespace App\Features\Seeders\Demo;

use App\Enums\Acl\Role;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Podcast;
use App\Models\RadioStation;
use App\Models\Setting;
use App\Models\Song;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\View\Components\Factory;

final class DemoSummary
{
    public static function render(Command $command): void
    {
        $components = new Factory($command->getOutput());
        $accounts = DemoAccounts::accounts();
        $effectiveRoles = self::effectiveRoles($accounts);

        $components->info(sprintf('Demo URL: %s', config('app.url')));
        $command->newLine();

        foreach ($accounts as $account) {
            $role = $effectiveRoles[$account['email']] ?? $account['role'];
            $email = $account['verified'] ? sprintf('%s (verified)', $account['email']) : $account['email'];

            $components->twoColumnDetail(self::accountLabel($account, $role), $email);
        }

        $components->twoColumnDetail('Password (all accounts)', DemoAccounts::PASSWORD);
        $command->newLine();

        foreach (self::counts() as $label => $count) {
            $components->twoColumnDetail($label, (string) $count['actual']);

            if ($count['actual'] < $count['expected']) {
                $components->warn(sprintf('%s: expected %d, found %d.', $label, $count['expected'], $count['actual']));
            }
        }

        $command->newLine();
        $components->success('Demo ready.');
    }

    /**
     * @param array{role: Role, name: string, email: string, verified: bool, artist: bool} $account
     */
    private static function accountLabel(array $account, Role $effectiveRole): string
    {
        if ($account['artist']) {
            return sprintf('Artist (%s)', $account['name']);
        }

        if ($account['role'] === $effectiveRole) {
            return $account['role']->label();
        }

        return sprintf('%s (as %s — Plus required)', $account['role']->label(), $effectiveRole->label());
    }

    /**
     * @param list<array{role: Role, name: string, email: string, verified: bool, artist: bool}> $accounts
     *
     * @return array<string, Role>
     */
    private static function effectiveRoles(array $accounts): array
    {
        $users = User::query()->whereIn('email', array_column($accounts, 'email'))->with('roles')->get();

        $roles = [];

        foreach ($users as $user) {
            $role = Role::tryFrom($user->getRoleNames()->first() ?? '');

            if ($role) {
                $roles[$user->email] = $role;
            }
        }

        return $roles;
    }

    /**
     * @return array<string, array{actual: int, expected: int}>
     */
    private static function counts(): array
    {
        return [
            'Users' => ['actual' => User::query()->count(), 'expected' => 8],
            'Artists' => ['actual' => Artist::query()->count(), 'expected' => 4],
            'Albums' => ['actual' => Album::query()->count(), 'expected' => 4],
            'Songs' => ['actual' => Song::query()->whereNull('podcast_id')->count(), 'expected' => 12],
            'Radio stations' => ['actual' => RadioStation::query()->count(), 'expected' => 4],
            'Podcasts' => ['actual' => Podcast::query()->count(), 'expected' => 4],
            'Podcast episodes' => ['actual' => Song::query()->whereNotNull('podcast_id')->count(), 'expected' => 8],
            'Welcome messages' => ['actual' => self::welcomeMessageCount(), 'expected' => 1],
            'Embedded pages' => ['actual' => self::embeddedPageCount(), 'expected' => 1],
        ];
    }

    private static function welcomeMessageCount(): int
    {
        $welcomeMessage = Setting::get('welcome_message');
        $body = is_array($welcomeMessage) ? $welcomeMessage['body'] ?? null : null;

        return is_string($body) && $body !== '' ? 1 : 0;
    }

    private static function embeddedPageCount(): int
    {
        $embeddedPages = Setting::get('embedded_pages');

        return is_array($embeddedPages) ? count($embeddedPages) : 0;
    }
}
