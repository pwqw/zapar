<?php

namespace App\Features\Auth\Http\Requests;

use App\Http\Requests\API\Request;
use Illuminate\Validation\Rule;

class IndexLegalAcceptancesRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'email' => [Rule::nullable(), Rule::string()->max(255)],
            'page' => [Rule::nullable(), Rule::numeric()->integer()->min(1)],
            'per_page' => [Rule::nullable(), Rule::numeric()->integer()->min(1)->max(100)],
        ];
    }
}
