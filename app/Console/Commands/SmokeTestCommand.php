<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use RuntimeException;
use Throwable;

// @mago-ignore lint:cyclomatic-complexity
class SmokeTestCommand extends Command
{
    protected $signature = 'zapar:smoke-test
        {--url= : Absolute URL to check; defaults to the application URL plus the path}
        {--path=api/ping : Application path to check}
        {--timeout=10 : Request timeout in seconds}';

    protected $description = 'Verify the application responds and its database and cache are usable';

    public function handle(): int
    {
        $timeout = filter_var($this->option('timeout'), FILTER_VALIDATE_INT);

        if ($timeout === false || $timeout < 1) {
            $this->components->error('The --timeout option must be a positive integer.');

            return self::FAILURE;
        }

        $path = ltrim((string) $this->option('path'), '/');
        $url = (string) ($this->option('url') ?: app_url($path));

        $httpPassed = $this->checkHttp($url, $path, $timeout);
        $databasePassed = $this->checkDatabase();
        $cachePassed = $this->checkCache();

        return $httpPassed && $databasePassed && $cachePassed ? self::SUCCESS : self::FAILURE;
    }

    private function checkHttp(string $url, string $path, int $timeout): bool
    {
        try {
            return $this->reportHttpResponse($url, Http::timeout($timeout)->get($url));
        } catch (ConnectionException) {
            return $this->checkFallbackHttp($url, $path, $timeout);
        } catch (Throwable $exception) {
            $this->components->error(sprintf('HTTP check failed for %s: %s', $url, $exception->getMessage()));

            return false;
        }
    }

    private function checkFallbackHttp(string $url, string $path, int $timeout): bool
    {
        $applicationUrl = Uri::of((string) config('app.url'));
        $host = $applicationUrl->host();

        if ($host === null || $host === '') {
            $this->components->error('HTTP fallback failed: APP_URL has no host.');

            return false;
        }

        $target = Uri::of($url);
        $fallbackPath = ltrim($target->path(), '/') ?: $path;
        $port = $applicationUrl->port();
        $query = (string) $target->query();
        $fallbackUrl = sprintf(
            'http://127.0.0.1%s/%s%s',
            $port === null ? '' : ':' . $port,
            $fallbackPath,
            $query === '' ? '' : '?' . $query,
        );

        try {
            $response = Http::timeout($timeout)->withHeaders(['Host' => $host])->get($fallbackUrl);
        } catch (Throwable $exception) {
            $this->components->error(sprintf(
                'HTTP check failed for %s and its 127.0.0.1 fallback: %s',
                $fallbackUrl,
                $exception->getMessage(),
            ));

            return false;
        }

        return $this->reportHttpResponse($fallbackUrl, $response);
    }

    private function reportHttpResponse(string $url, Response $response): bool
    {
        if ($response->status() !== 200) {
            $this->components->error(sprintf('HTTP check failed: %s returned %d.', $url, $response->status()));

            return false;
        }

        $this->components->info(sprintf('HTTP check passed: %s returned 200.', $url));

        return true;
    }

    private function checkDatabase(): bool
    {
        try {
            DB::select('select 1');
        } catch (Throwable $exception) {
            $this->components->error(sprintf('Database check failed: %s', $exception->getMessage()));

            return false;
        }

        $this->components->info('Database check passed: select 1 succeeded.');

        return true;
    }

    private function checkCache(): bool
    {
        $key = 'zapar-smoke-test-' . Str::uuid()->toString();

        try {
            Cache::put($key, 'ok', 60);
            $value = Cache::get($key);
            Cache::forget($key);

            throw_unless($value === 'ok', new RuntimeException('The cached value did not round-trip.'));
        } catch (Throwable $exception) {
            $this->components->error(sprintf('Cache check failed: %s', $exception->getMessage()));

            return false;
        }

        $this->components->info('Cache check passed: put, get and forget succeeded.');

        return true;
    }
}
