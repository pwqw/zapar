<?php

namespace Tests\Feature\Commands;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\DatabaseBackupService;
use Illuminate\Support\Facades\File;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BackupDatabaseCommandTest extends TestCase
{
    #[Test]
    public function reportsTheWrittenBackup(): void
    {
        $path = artifact_path('backup-command-test.sql.gz');
        File::put($path, 'backup');

        $this->mock(DatabaseBackupService::class, static function (MockInterface $mock) use ($path): void {
            $mock->shouldReceive('create')->once()->with('storage/app/backups', 1024)->andReturn($path);
        });

        $this
            ->artisan('zapar:backup-database')
            ->expectsOutputToContain('Database backup written to ' . str_replace(base_path() . '/', '', $path))
            ->assertSuccessful();
    }

    #[Test]
    public function reportsTheFailureCause(): void
    {
        $this->mock(DatabaseBackupService::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('create')->once()->andThrow(new DatabaseBackupFailedException('the disk is full'));
        });

        $this->artisan('zapar:backup-database')->expectsOutputToContain('the disk is full')->assertFailed();
    }
}
