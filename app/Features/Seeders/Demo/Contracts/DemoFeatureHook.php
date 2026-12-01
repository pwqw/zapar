<?php

namespace App\Features\Seeders\Demo\Contracts;

interface DemoFeatureHook
{
    public function isAvailable(): bool;

    public function seed(): void;

    public function seededMessage(): string;
}
