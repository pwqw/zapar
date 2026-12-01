<?php

namespace App\Services\Backup;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Contracts\BackupVerifier;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

final class GzipBackupVerifier implements BackupVerifier
{
    public function assertValid(string $path, int $minimumBytes): void
    {
        throw_unless(
            File::exists($path),
            DatabaseBackupFailedException::class,
            sprintf('The backup file "%s" was not written.', $path),
        );

        $size = File::size($path);

        throw_if(
            $size < $minimumBytes,
            DatabaseBackupFailedException::class,
            sprintf('The backup is %d bytes, below the minimum of %d bytes.', $size, $minimumBytes),
        );

        $integrityCheck = new Process(['gzip', '-t', $path]);
        $integrityCheck->run();

        throw_unless(
            $integrityCheck->isSuccessful(),
            DatabaseBackupFailedException::class,
            sprintf('gzip -t rejected the backup: %s', trim($integrityCheck->getErrorOutput())),
        );

        $contentCheck = new Process([
            'sh',
            '-c',
            sprintf('gzip -dc %s | grep -q %s', escapeshellarg($path), escapeshellarg('CREATE TABLE')),
        ]);
        $contentCheck->run();

        throw_unless(
            $contentCheck->isSuccessful(),
            DatabaseBackupFailedException::class,
            'The decompressed backup contains no CREATE TABLE statement.',
        );
    }
}
