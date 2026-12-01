<?php

namespace App\Features\MySongs\Http\Requests;

use App\Builders\SongBuilder;
use App\Http\Requests\API\Request;
use Illuminate\Validation\Rule;

/**
 * @property-read ?string $sort
 * @property-read ?string $order
 * @property-read ?int $limit
 */
class QueueMySongsRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'sort' => [
                'required_unless:order,rand',
                Rule::string(),
                Rule::in([...array_keys(SongBuilder::SORT_COLUMNS_NORMALIZE_MAP), 'favorite']),
            ],
            'order' => [Rule::sometimes(), Rule::in(['asc', 'desc', 'rand'])],
            'limit' => [Rule::sometimes(), Rule::numeric()->integer()->min(1)->max(500)],
        ];
    }
}
