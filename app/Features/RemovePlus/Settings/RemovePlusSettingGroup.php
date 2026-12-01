<?php

namespace App\Features\RemovePlus\Settings;

use App\Models\Setting;
use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;

class RemovePlusSettingGroup implements SettingGroup
{
    private const string STORAGE_KEY = 'remove_plus';

    private const array FIELDS = [
        'remove_plus',
        'hide_plus_prompts',
        'hide_attribution',
        'hide_sponsorship_bar',
    ];

    public function key(): string
    {
        return 'remove-plus';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return array_fill_keys(self::FIELDS, [Rule::required(), Rule::boolean()]);
    }

    /** @inheritdoc */
    public function read(): array
    {
        return self::normalize(Setting::get(self::STORAGE_KEY));
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        $values = self::normalize($payload);

        if (!in_array(true, $values, true)) {
            Setting::set(self::STORAGE_KEY, null);

            return;
        }

        Setting::set(self::STORAGE_KEY, $values);
    }

    /**
     * @return array{
     *     remove_plus: bool,
     *     hide_plus_prompts: bool,
     *     hide_attribution: bool,
     *     hide_sponsorship_bar: bool,
     * }
     */
    private static function normalize(mixed $stored): array
    {
        $values = is_array($stored) ? $stored : [];

        return [
            'remove_plus' => (bool) ($values['remove_plus'] ?? false),
            'hide_plus_prompts' => (bool) ($values['hide_plus_prompts'] ?? false),
            'hide_attribution' => (bool) ($values['hide_attribution'] ?? false),
            'hide_sponsorship_bar' => (bool) ($values['hide_sponsorship_bar'] ?? false),
        ];
    }
}
