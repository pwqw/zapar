<?php

namespace App\Features\Seeders\Services;

use App\Features\Seeders\Demo\DemoAccounts;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\File;

final class DemoMediaInstaller
{
    public function __construct(
        #[Config('koel.media_path')]
        private readonly ?string $configuredMediaPath,
    ) {}

    public function rootPath(): string
    {
        $storedMediaPath = Setting::get('media_path');

        if (is_string($storedMediaPath) && $storedMediaPath !== '') {
            return self::normalizePath($storedMediaPath);
        }

        if ($this->configuredMediaPath) {
            return self::normalizePath($this->configuredMediaPath);
        }

        return storage_path('app/demo-media');
    }

    public function install(Command $command): void
    {
        $source = self::sourcePath();

        if (!File::isReadable($source)) {
            $command->warn(sprintf('Demo audio source %s is not readable. Skipping media installation.', $source));

            return;
        }

        $root = $this->rootPath();
        $songsDirectory = $root . DIRECTORY_SEPARATOR . 'songs';

        File::ensureDirectoryExists($songsDirectory);
        File::ensureDirectoryExists($root . DIRECTORY_SEPARATOR . 'podcasts');
        File::delete(File::glob($songsDirectory . DIRECTORY_SEPARATOR . 'demo-*.mp3'));

        foreach (DemoAccounts::audioSlugs() as $slug) {
            $destination = $root . DIRECTORY_SEPARATOR . DemoAccounts::songPath($slug);

            if (!File::copy($source, $destination)) {
                $command->warn(sprintf('Could not install demo audio for %s.', $slug));
            }
        }
    }

    private static function sourcePath(): string
    {
        return dirname(__DIR__) . '/resources/audio/demo.mp3';
    }

    private static function normalizePath(string $path): string
    {
        $trimmed = rtrim($path, '/\\');

        return $trimmed === '' ? DIRECTORY_SEPARATOR : $trimmed;
    }
}
