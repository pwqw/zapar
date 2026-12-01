<?php

namespace App\Services\Backup;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Contracts\BackupDumper;
use Symfony\Component\Process\Process;
use Throwable;

final class ProcessBackupDumper implements BackupDumper
{
    public function dump(array $command, array $environment, string $compressedPath): void
    {
        $process = new Process($command, base_path(), $environment);
        $process->setTimeout(null);

        $stream = gzopen($compressedPath, 'wb6');

        if ($stream === false) {
            throw new DatabaseBackupFailedException(sprintf(
                'The compressed backup file "%s" could not be opened.',
                $compressedPath,
            ));
        }

        try {
            $process->run(static function (string $type, string $buffer) use ($stream): void {
                if ($type === Process::OUT) {
                    gzwrite($stream, $buffer);
                }
            });
        } catch (Throwable $exception) {
            throw new DatabaseBackupFailedException(
                sprintf('The %s dump could not run: %s', $command[0], $exception->getMessage()),
                previous: $exception,
            );
        } finally {
            gzclose($stream);
        }

        if ($process->isSuccessful()) {
            return;
        }

        $binary = $command[0];

        throw_if(
            $process->getExitCode() === 127,
            DatabaseBackupFailedException::class,
            sprintf('The %s binary was not found; install it and retry.', $binary),
        );

        throw new DatabaseBackupFailedException(sprintf(
            'The %s dump failed with exit code %d: %s',
            $binary,
            (int) $process->getExitCode(),
            trim($process->getErrorOutput()) ?: 'no error output',
        ));
    }
}
