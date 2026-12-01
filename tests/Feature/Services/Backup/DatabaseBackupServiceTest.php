<?php

namespace Tests\Feature\Services\Backup;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Contracts\BackupDumper;
use App\Services\Backup\DatabaseBackupService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\sandbox_path;

class DatabaseBackupServiceTest extends TestCase
{
    private string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sandbox_path('backups/' . Str::uuid());

        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => 'mysql',
                'host' => 'db.internal',
                'port' => 3306,
                'database' => 'koel',
                'username' => 'koel',
                'password' => 'super-secret',
            ],
        ]);
    }

    #[Test]
    public function writesAndVerifiesACompressedBackup(): void
    {
        $dumper = new class("CREATE TABLE songs (id integer);\n" . Str::random(8192)) implements BackupDumper {
            public function __construct(
                private readonly string $dump,
            ) {}

            public function dump(array $command, array $environment, string $compressedPath): void
            {
                File::put($compressedPath, gzencode($this->dump, 9));
            }
        };

        $this->app->instance(BackupDumper::class, $dumper);

        $path = $this->app->make(DatabaseBackupService::class)->create($this->directory, 1024);

        self::assertFileExists($path);
        self::assertMatchesRegularExpression('/zapar-\d{8}-\d{6}\.sql\.gz$/', $path);
        self::assertGreaterThanOrEqual(1024, File::size($path));
        self::assertSame([], File::glob($this->directory . '/.zapar-backup-*'));
    }

    #[Test]
    public function rejectsANonGzipDumpAndLeavesNoPartialFile(): void
    {
        $dumper = new class implements BackupDumper {
            public function dump(array $command, array $environment, string $compressedPath): void
            {
                File::put($compressedPath, 'this is not a gzip archive');
            }
        };

        $this->app->instance(BackupDumper::class, $dumper);

        try {
            $this->app->make(DatabaseBackupService::class)->create($this->directory, 1);
            self::fail('The service accepted an invalid dump.');
        } catch (DatabaseBackupFailedException) {
            self::assertSame([], File::glob($this->directory . '/zapar-*.sql.gz'));
            self::assertSame([], File::glob($this->directory . '/.zapar-backup-*'));
        }
    }

    #[Test]
    public function rejectsAnEmptyDumpAndLeavesNoPartialFile(): void
    {
        $dumper = new class implements BackupDumper {
            public function dump(array $command, array $environment, string $compressedPath): void
            {
                File::put($compressedPath, gzencode('', 9));
            }
        };

        $this->app->instance(BackupDumper::class, $dumper);

        try {
            $this->app->make(DatabaseBackupService::class)->create($this->directory, 1024);
            self::fail('The service accepted an empty dump.');
        } catch (DatabaseBackupFailedException) {
            self::assertSame([], File::glob($this->directory . '/zapar-*.sql.gz'));
            self::assertSame([], File::glob($this->directory . '/.zapar-backup-*'));
        }
    }
}
