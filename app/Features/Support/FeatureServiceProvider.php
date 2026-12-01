<?php

namespace App\Features\Support;

use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Settings\Contracts\SettingGroup;
use App\Settings\SettingGroupRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Base class for feature modules.
 *
 * A feature lives in `app/Features/<Module>/` and ships everything it needs:
 *
 *   FeatureServiceProvider.php      this file's subclass
 *   routes/api.php                  routes registered under `api`
 *   routes/web.php                  routes registered under `web`
 *   database/migrations/            migrations loaded for the module
 *   resources/views/                Blade views, namespaced with the feature slug
 *   resources/lang/                 translations, namespaced with the feature slug
 *   Settings/                       setting groups (see App\Settings\Contracts\SettingGroup)
 *
 * The provider is discovered automatically by `bootstrap/providers.php`; a feature
 * never edits that file or any other central file to wire itself up.
 */
abstract class FeatureServiceProvider extends ServiceProvider
{
    final public function boot(): void
    {
        $modulePath = $this->modulePath();
        $slug = $this->slug();
        $viewsPath = $modulePath . '/resources/views';

        $this->loadMigrationsFrom($modulePath . '/database/migrations');

        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $slug);
        }

        $this->loadTranslationsFrom($modulePath . '/resources/lang', $slug);

        $this->loadFeatureRoutes($modulePath);

        $this->registerSupport();
        $this->registerSettingGroups();

        $this->app->singletonIf(CspDirectiveRegistry::class);
        $this->cspDirectives($this->app->make(CspDirectiveRegistry::class));

        $this->bootFeature();
    }

    /**
     * Kebab-case identifier of the module, derived from its directory name:
     * `App\Features\MySongs` becomes `my-songs`.
     */
    public function slug(): string
    {
        return Str::kebab(class_basename(Str::beforeLast(static::class, '\\')));
    }

    /**
     * Hook for feature-specific boot logic (observers, view composers, registry entries, ...).
     */
    protected function bootFeature(): void {}

    /**
     * Directives the feature adds to the Content-Security-Policy header.
     *
     * See App\Features\Support\Csp\CspDirectiveRegistry.
     */
    public function cspDirectives(CspDirectiveRegistry $registry): void {}

    /**
     * Abilities the feature adds on top of the core policies, keyed by ability name.
     *
     * A callback returns `true` to grant the ability, `false` to deny it, or `null` to
     * let the core policy decide. See App\Features\Support\AbilityRegistry.
     *
     * @return array<string, callable>
     */
    protected function abilities(): array
    {
        return [];
    }

    /**
     * Setting groups the feature contributes to the settings registry.
     *
     * @return SettingGroup[]
     */
    protected function settingGroups(): array
    {
        return [];
    }

    private function registerSupport(): void
    {
        $registry = $this->app->make(AbilityRegistry::class);
        $registry->install();

        foreach ($this->abilities() as $ability => $callback) {
            $registry->register($ability, $callback);
        }
    }

    private function registerSettingGroups(): void
    {
        $registry = $this->app->make(SettingGroupRegistry::class);

        foreach ($this->settingGroups() as $group) {
            $registry->add($group);
        }
    }

    private function modulePath(): string
    {
        return dirname((new ReflectionClass($this))->getFileName());
    }

    private function loadFeatureRoutes(string $modulePath): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $apiRoutes = $modulePath . '/routes/api.php';

        if (is_file($apiRoutes)) {
            Route::prefix('api')->middleware('api')->group($apiRoutes);
        }

        $webRoutes = $modulePath . '/routes/web.php';

        if (is_file($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }
    }
}
