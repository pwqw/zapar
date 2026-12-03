<?php

namespace App\Features\Auth\Http\Requests;

use App\Http\Requests\API\Request;
use Illuminate\Validation\Rule;

class GoogleMobileLoginRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'id_token' => [Rule::required(), Rule::string()->max(4096)],
        ];
    }
}
