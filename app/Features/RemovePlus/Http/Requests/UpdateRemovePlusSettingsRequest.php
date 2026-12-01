<?php

namespace App\Features\RemovePlus\Http\Requests;

use App\Features\RemovePlus\Settings\RemovePlusSettingGroup;
use App\Http\Requests\API\Request;

class UpdateRemovePlusSettingsRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return app(RemovePlusSettingGroup::class)->rules();
    }
}
