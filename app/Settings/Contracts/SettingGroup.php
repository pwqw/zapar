<?php

namespace App\Settings\Contracts;

interface SettingGroup
{
    public function key(): string;

    /**
     * Validation rules for the update payload.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Current values of the group.
     *
     * @return array<string, mixed>
     */
    public function read(): array;

    /**
     * Persist a payload that has already been validated against rules().
     *
     * @param array<string, mixed> $payload
     */
    public function write(array $payload): void;
}
