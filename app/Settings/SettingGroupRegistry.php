<?php

namespace App\Settings;

use App\Exceptions\SettingGroupNotFoundException;
use App\Settings\Contracts\SettingGroup;

class SettingGroupRegistry
{
    /** @var array<string, SettingGroup> */
    private array $groups = [];

    public function add(SettingGroup $group): void
    {
        $this->groups[$group->key()] = $group;
    }

    public function get(string $key): SettingGroup
    {
        throw_unless(isset($this->groups[$key]), SettingGroupNotFoundException::class, $key);

        return $this->groups[$key];
    }

    /**
     * @return array<string, SettingGroup>
     */
    public function all(): array
    {
        return $this->groups;
    }
}
