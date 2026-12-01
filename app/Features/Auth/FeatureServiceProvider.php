<?php

namespace App\Features\Auth;

use App\Features\Auth\Console\Commands\PruneAnonymousSessionsCommand;
use App\Features\Auth\Listeners\TransferAnonymousConsent;
use App\Features\Auth\Settings\LegalSettingGroup;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Models\PersonalAccessToken;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpFoundation\Response;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [new LegalSettingGroup()];
    }

    /** @inheritdoc */
    protected function abilities(): array
    {
        return [
            'access' => static function (User $user, mixed $entity): ?bool {
                if (!$user->isAnonymous() || !$entity instanceof Song || $entity->is_public) {
                    return null;
                }

                abort(Response::HTTP_FORBIDDEN, __('auth::anonymous.forbidden'));
            },
            'download' => self::denyAnonymous(...),
            'upload' => self::denyAnonymous(...),
        ];
    }

    protected function bootFeature(): void
    {
        $this->commands([PruneAnonymousSessionsCommand::class]);

        Event::listen('eloquent.created: ' . PersonalAccessToken::class, TransferAnonymousConsent::class);
    }

    private static function denyAnonymous(User $user): null
    {
        if (!$user->isAnonymous()) {
            return null;
        }

        abort(Response::HTTP_FORBIDDEN, __('auth::anonymous.forbidden'));
    }
}
