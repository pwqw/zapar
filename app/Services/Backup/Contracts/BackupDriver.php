<?php

namespace App\Services\Backup\Contracts;

interface BackupDriver
{
    public function supports(string $driver): bool;

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string>
     */
    public function command(array $config): array;

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, string>
     */
    public function environment(array $config): array;
}
