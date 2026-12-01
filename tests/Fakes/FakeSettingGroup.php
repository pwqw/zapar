<?php

namespace Tests\Fakes;

use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;

class FakeSettingGroup implements SettingGroup
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private readonly string $key = 'fake',
        private array $values = [],
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function rules(): array
    {
        return [
            'enabled' => [Rule::required(), Rule::boolean()],
        ];
    }

    public function read(): array
    {
        return $this->values;
    }

    public function write(array $payload): void
    {
        $this->values = $payload;
    }
}
