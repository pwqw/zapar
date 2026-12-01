<?php

namespace App\Features\EmbeddedPages\Http\Requests;

use App\Features\EmbeddedPages\Settings\EmbeddedPagesSettingGroup;
use App\Http\Requests\API\Request;

class UpdateEmbeddedPagesRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return app(EmbeddedPagesSettingGroup::class)->rules();
    }
}
