<?php

namespace App\Services\Backup\Contracts;

interface BackupDumper
{
    /**
     * Run the dump command and write its gzip-compressed output to the given path.
     *
     * @param array<string> $command
     * @param array<string, string> $environment
     */
    public function dump(array $command, array $environment, string $compressedPath): void;
}
