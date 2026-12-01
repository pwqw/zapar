<?php

namespace App\Services\Backup\Contracts;

interface BackupVerifier
{
    public function assertValid(string $path, int $minimumBytes): void;
}
