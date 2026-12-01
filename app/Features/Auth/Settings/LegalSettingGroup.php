<?php

namespace App\Features\Auth\Settings;

use App\Features\Auth\Rules\LegalUrl;
use App\Models\Setting;
use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;

class LegalSettingGroup implements SettingGroup
{
    private const array FIELDS = [
        'terms_url',
        'privacy_url',
        'terms_text',
        'privacy_text',
        'version',
    ];

    public function key(): string
    {
        return 'legal';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'terms_url' => [Rule::nullable(), Rule::string()->max(2048), new LegalUrl()],
            'privacy_url' => [Rule::nullable(), Rule::string()->max(2048), new LegalUrl()],
            'terms_text' => [Rule::nullable(), Rule::string()->max(5000)],
            'privacy_text' => [Rule::nullable(), Rule::string()->max(5000)],
            'version' => [Rule::nullable(), Rule::string()->max(64)],
        ];
    }

    /** @inheritdoc */
    public function read(): array
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $stored = Setting::get(self::storageKey($field));
            $values[$field] = is_string($stored) ? $stored : null;
        }

        return $values;
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $payload)) {
                continue;
            }

            Setting::set(self::storageKey($field), $payload[$field]);
        }
    }

    private static function storageKey(string $field): string
    {
        return 'legal_' . $field;
    }
}
