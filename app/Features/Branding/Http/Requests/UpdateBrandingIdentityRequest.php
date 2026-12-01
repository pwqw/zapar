<?php

namespace App\Features\Branding\Http\Requests;

use App\Features\Branding\Settings\BrandingIdentitySettingGroup;
use App\Http\Requests\API\Request;

class UpdateBrandingIdentityRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return app(BrandingIdentitySettingGroup::class)->rules();
    }

    /** @inheritdoc */
    public function messages(): array
    {
        return app(BrandingIdentitySettingGroup::class)->messages();
    }
}
