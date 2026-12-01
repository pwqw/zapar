<?php

namespace App\Features\Auth\Http\Requests;

use App\Features\Auth\Settings\LegalSettingGroup;
use App\Http\Requests\API\Request;

class UpdateLegalSettingsRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return (new LegalSettingGroup())->rules();
    }
}
