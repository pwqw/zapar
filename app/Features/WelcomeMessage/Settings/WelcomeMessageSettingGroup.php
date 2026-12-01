<?php

namespace App\Features\WelcomeMessage\Settings;

use App\Features\WelcomeMessage\Rules\SafeLinkUrl;
use App\Models\Setting;
use App\Services\RichTextSanitizer;
use App\Settings\Contracts\SettingGroup;
use Closure;
use Illuminate\Validation\Rule;

class WelcomeMessageSettingGroup implements SettingGroup
{
    private const string STORAGE_KEY = 'welcome_message';

    public function __construct(
        private readonly RichTextSanitizer $sanitizer,
    ) {}

    public function key(): string
    {
        return 'welcome-message';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'body' => [Rule::nullable(), Rule::string()->max(5000)],
            'variables' => [
                Rule::array(),
                'max:20',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) && VariableList::hasDuplicateNames($value)) {
                        $fail(__('welcome-message::welcome_message.duplicate_variables'));
                    }
                },
            ],
            'variables.*.name' => [
                Rule::required(),
                Rule::string()->max(50),
                Rule::regex('/^[A-Za-z0-9_-]+$/'),
            ],
            'variables.*.url' => [Rule::nullable(), Rule::string()->max(2048), new SafeLinkUrl()],
        ];
    }

    /** @inheritdoc */
    public function read(): array
    {
        $stored = Setting::get(self::STORAGE_KEY);

        if (!is_array($stored)) {
            return self::emptyMessage();
        }

        $storedBody = $stored['body'] ?? null;
        $body = is_string($storedBody) ? $this->sanitizer->sanitize($storedBody) : null;

        if ($body === null) {
            return self::emptyMessage();
        }

        return [
            'body' => $body,
            'variables' => VariableList::normalize($stored['variables'] ?? []),
        ];
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        $rawBody = $payload['body'] ?? null;
        $body = is_string($rawBody) ? $this->sanitizer->sanitize($rawBody) : null;

        if ($body === null) {
            Setting::set(self::STORAGE_KEY, null);

            return;
        }

        Setting::set(self::STORAGE_KEY, [
            'body' => $body,
            'variables' => VariableList::normalize($payload['variables'] ?? []),
        ]);
    }

    /** @return array{body: null, variables: array{}} */
    private static function emptyMessage(): array
    {
        return ['body' => null, 'variables' => []];
    }
}
