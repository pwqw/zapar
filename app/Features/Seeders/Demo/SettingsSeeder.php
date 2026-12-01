<?php

namespace App\Features\Seeders\Demo;

use App\Features\Seeders\Services\DemoMediaInstaller;
use App\Models\Setting;

final class SettingsSeeder
{
    public function __construct(
        private readonly DemoMediaInstaller $mediaInstaller,
    ) {}

    public function run(): void
    {
        Setting::set('media_path', $this->mediaInstaller->rootPath());
    }
}
