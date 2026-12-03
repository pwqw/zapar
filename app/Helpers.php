<?php

use App\Facades\Hooks;
use App\Facades\License;
use App\Repositories\OrganizationRepository;
use App\Seo\SeoHeadRenderer;
use App\Services\BuildIdentifier;
use App\Services\Image\ImageStorage;
use App\Services\SettingService;
use App\Values\Branding;
use App\Values\HookHandle;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Webmozart\Assert\Assert;

/**
 * Get a URL for static file requests.
 * If this installation of Koel has a CDN_URL configured, use it as the base.
 * Otherwise, just use a full URL to the asset.
 *
 * @param string|null $name The optional resource name/path
 */
function static_url(?string $name = null): string
{
    $cdnUrl = trim(config('koel.cdn.url'), '/ ');

    return $cdnUrl ? $cdnUrl . '/' . trim(ltrim($name, '/')) : trim(asset($name));
}

function base_url(): string
{
    return rtrim(url('/'), '/') . '/';
}

function app_url(string $path = ''): string
{
    return rtrim(config('app.url'), '/') . '/' . ltrim($path, '/');
}

function client_url(string $path): string
{
    $path = ltrim($path, '/');

    return app_url(config('koel.clean_urls.enabled') ? $path : "#/$path");
}

function image_storage_path(?string $fileName, ?string $default = null, bool $ensureDirectoryExists = true): ?string
{
    if (!$fileName) {
        return $default;
    }

    $path = public_path(config('koel.image_storage_dir') . DIRECTORY_SEPARATOR . $fileName);

    if ($ensureDirectoryExists && !is_dir(dirname($path))) {
        File::ensureDirectoryExists(dirname($path));
    }

    return $path;
}

function image_storage_url(?string $fileName, ?string $default = null): ?string
{
    if (!$fileName) {
        return $default;
    }

    return config('filesystems.disks.images.url')
        ? ImageStorage::disk()->url($fileName)
        : static_url(config('koel.image_storage_dir') . '/' . $fileName);
}

function artifact_path(?string $subPath = null, $ensureDirectoryExists = true): string
{
    $path = Str::finish(config('koel.artifacts_path'), DIRECTORY_SEPARATOR);

    if ($subPath) {
        $path .= ltrim($subPath, DIRECTORY_SEPARATOR);
    }

    if ($ensureDirectoryExists) {
        File::ensureDirectoryExists(Str::endsWith($path, DIRECTORY_SEPARATOR) ? $path : dirname($path));
    }

    return $path;
}

function koel_version(): string
{
    return trim(File::get(base_path('.version')));
}

function koel_user_agent(): string
{
    return sprintf('%s/%s( %s )', config('app.name'), koel_version(), config('app.url'));
}

function rescue_if($condition, callable $callback, $default = null): mixed
{
    return value($condition) ? rescue($callback, $default) : $default;
}

function rescue_unless($condition, callable $callback, $default = null): mixed
{
    return rescue_if(!$condition, $callback, $default);
}

function gravatar(string $email, int $size = 192): string
{
    $query = http_build_query([
        's' => $size,
        'd' => config('services.gravatar.default'),
    ]);

    return sprintf('%s/%s?%s', config('services.gravatar.url'), hash('sha256', Str::lower(trim($email))), $query);
}

function avatar_or_gravatar(?string $avatar, string $email): string
{
    if (!$avatar) {
        return gravatar($email);
    }

    if (Str::startsWith($avatar, ['http://', 'https://'])) {
        return $avatar;
    }

    return image_storage_url($avatar);
}

/**
 * A quick check to determine if a mailer is configured.
 * This is not bulletproof but should work in most cases.
 */
function mailer_configured(): bool
{
    return config('mail.default') && !in_array(config('mail.default'), ['log', 'array'], true);
}

/** @return array<string> */
function collect_sso_providers(): array
{
    if (License::isCommunity()) {
        return [];
    }

    $providers = [];

    if (sso_google_configured()) {
        $providers[] = 'Google';
    }

    if (config('services.oidc.issuer') && config('services.oidc.client_id') && config('services.oidc.client_secret')) {
        $providers[] = 'OpenID Connect';
    }

    return $providers;
}

function sso_google_configured(): bool
{
    if (!config('services.google.enabled')) {
        return false;
    }

    $clientId = config('services.google.client_id');
    $clientSecret = config('services.google.client_secret');
    $redirect = config('services.google.redirect');

    if (!is_string($clientId) || $clientId === '') {
        return false;
    }

    if (!is_string($clientSecret) || $clientSecret === '') {
        return false;
    }

    if (!is_string($redirect) || $redirect === '') {
        return false;
    }

    return str_starts_with($redirect, '/') || filter_var($redirect, FILTER_VALIDATE_URL) !== false;
}

function sso_google_mobile_configured(): bool
{
    $clientId = config('services.google.mobile_client_id');

    return is_string($clientId) && trim($clientId) !== '';
}

function get_mtime(string|SplFileInfo $path): int
{
    $path = is_string($path) ? $path : $path->getPathname();

    // Workaround for #344, where getMTime() fails for certain files with Unicode names on Windows.
    return rescue(static fn () => File::lastModified($path)) ?? time();
}

/**
 * Simple, non-cryptographically secure hash function for strings.
 * This is used for generating hashes for identifiers that do not require high security.
 */
function simple_hash(?string $string): string
{
    return md5("koel-hash:$string");
}

function is_image(string $path): bool
{
    return rescue(static fn () => (bool) exif_imagetype($path)) ?? false;
}

/**
 * @param string|int ...$parts
 */
function cache_key(...$parts): string
{
    return simple_hash(implode('.', $parts));
}

/**
 * @return array<string>
 */
function collect_accepted_audio_extensions(): array
{
    return array_values(
        collect(array_values(config('koel.streaming.supported_mime_types')))
            ->flatten()
            ->unique()
            ->map(Str::lower(...))
            ->toArray(),
    );
}

function find_ffmpeg_path(): ?string
{
    // for Unix-like systems, we can use the `which` command
    if (PHP_OS_FAMILY !== 'Windows') {
        $path = trim(shell_exec('which ffmpeg') ?: '');

        return $path && is_executable($path) ? $path : null;
    }

    // for Windows, we can check the `where` command
    $path = trim(shell_exec('where ffmpeg') ?: '');

    if ($path && is_executable($path)) {
        return $path;
    }

    // finally, check the PATH environment variable
    $path = getenv('PATH');

    if ($path) {
        $paths = explode(PATH_SEPARATOR, $path);

        foreach ($paths as $dir) {
            $ffmpegPath = rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . 'ffmpeg.exe';

            if (is_executable($ffmpegPath)) {
                return $ffmpegPath;
            }
        }
    }

    return null;
}

function koel_build_id(): ?string
{
    return once(static function (): ?string {
        /** @var BuildIdentifier $buildIdentifier */
        $buildIdentifier = app(BuildIdentifier::class);

        return $buildIdentifier->getId();
    });
}

function koel_branding(?string $key = null): Branding|string|null
{
    Assert::inArray($key, [null, 'name', 'logo', 'cover', 'favicon', 'description', 'share_image', 'accent_color']);

    $branding = once(static function (): Branding {
        /** @var SettingService $service */
        $service = app(SettingService::class);

        return $service->getBranding(app(OrganizationRepository::class)->getRequestedOrganization());
    });

    if (!$key) {
        return $branding;
    }

    return Arr::get($branding->toArray(), $key);
}

/**
 * Picks the text color with the best WCAG 2.1 contrast, mirroring resources/assets/js/utils/color.ts.
 * AA requires 4.5 for normal text and 3 for large text and UI components.
 */
function koel_readable_text_color(string $backgroundColor): string
{
    if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $backgroundColor, $match) !== 1) {
        return '#ffffff';
    }

    $hex = $match[1];

    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }

    $background = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

    $channelLuminance = static function (int|float $channel): float {
        $normalizedChannel = $channel / 255;

        return $normalizedChannel <= 0.040_45
            ? $normalizedChannel / 12.92
            : (($normalizedChannel + 0.055) / 1.055) ** 2.4;
    };

    $relativeLuminance = static function (array $rgb) use ($channelLuminance): float {
        [$red, $green, $blue] = $rgb;

        return (
            (0.2126 * $channelLuminance($red))
            + (0.7152 * $channelLuminance($green))
            + (0.0722 * $channelLuminance($blue))
        );
    };

    $contrastRatio = static function (array $first, array $second) use ($relativeLuminance): float {
        $firstLuminance = $relativeLuminance($first);
        $secondLuminance = $relativeLuminance($second);
        $lighterLuminance = max($firstLuminance, $secondLuminance);
        $darkerLuminance = min($firstLuminance, $secondLuminance);

        return ($lighterLuminance + 0.05) / ($darkerLuminance + 0.05);
    };

    $lightTextContrast = $contrastRatio([255, 255, 255], $background);
    $darkTextContrast = $contrastRatio([17, 17, 17], $background);

    if (max($lightTextContrast, $darkTextContrast) >= 4.5) {
        return $lightTextContrast >= $darkTextContrast ? '#ffffff' : '#111111';
    }

    return $contrastRatio([0, 0, 0], $background) >= $lightTextContrast ? '#000000' : '#ffffff';
}

function http_user_agent(): string
{
    return 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36';
}

function add_action(string $action, Closure $callback, int $priority = 10): HookHandle
{
    return Hooks::addAction($action, $callback, $priority);
}

function do_action(string $action, mixed ...$args): void
{
    Hooks::doAction($action, ...$args);
}

function add_filter(string $filter, Closure $callback, int $priority = 10): HookHandle
{
    return Hooks::addFilter($filter, $callback, $priority);
}

/**
 * @template T
 *
 * @param T $value
 *
 * @return T
 */
function apply_filters(string $filter, mixed $value, mixed ...$args): mixed
{
    return Hooks::applyFilters($filter, $value, ...$args);
}

function remove_action(HookHandle $handle): void
{
    Hooks::removeAction($handle);
}

function remove_filter(HookHandle $handle): void
{
    Hooks::removeFilter($handle);
}

/**
 * View bridge to the SEO head renderer: the title for the current request, or the given fallback.
 */
function seo_title(string $fallback): string
{
    /** @var SeoHeadRenderer $renderer */
    $renderer = app(SeoHeadRenderer::class);

    return $renderer->title(app(Request::class), $fallback);
}

/**
 * View bridge to the SEO head renderer: the metadata tags for the current request.
 */
function seo_head(): string
{
    /** @var SeoHeadRenderer $renderer */
    $renderer = app(SeoHeadRenderer::class);

    return $renderer->head(app(Request::class));
}
