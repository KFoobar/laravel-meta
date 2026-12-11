<?php

namespace KFoobar\LaravelMeta;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class MetaServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $lifetime = method_exists($this->app, 'scoped') ? 'scoped' : 'singleton';
        $this->app->{$lifetime}('meta.scope', static function (): Meta {
            return new Meta();
        });

        $this->app->bind('meta', static function (Application $app): Meta {
            $request = $app['request'] ?? null;
            if (($app['meta.request'] ?? null) !== $request) {
                $app->forgetInstance('meta.scope');
                $app->instance('meta.request', $request);
            }

            return $app->make('meta.scope');
        });
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return ['meta'];
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Blade::directive('setMeta', function ($arguments) {
            return "<?php Meta::set($arguments); ?>";
        });

        Blade::directive('getMeta', function ($arguments): string {
            return "<?php echo \\KFoobar\\LaravelMeta\\TagContructor::escape((string) Meta::get($arguments)); ?>";
        });

        Blade::directive('getTag', function ($arguments) {
            return "<?php echo Meta::tag($arguments); ?>";
        });

        Blade::directive('hasMeta', function ($arguments): string {
            return "<?php if (Meta::has($arguments)): ?>";
        });

        Blade::directive('endhasMeta', function (): string {
            return "<?php endif; ?>";
        });
    }
}
