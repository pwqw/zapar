<?php

namespace App\Features\WelcomeMessage\Http\Requests;

use App\Features\WelcomeMessage\Settings\WelcomeMessageSettingGroup;
use App\Http\Requests\API\Request;

class UpdateWelcomeMessageRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return app(WelcomeMessageSettingGroup::class)->rules();
    }
}
