<?php

namespace KFoobar\LaravelMeta;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class MetaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped('meta.scope', static fn (): Meta => new Meta());
        $this->app->bind('meta', static function (Application $app): Meta {
            $request = $app['request'] ?? null;
            if (($app['meta.request'] ?? null) !== $request) {
                $app->forgetInstance('meta.scope');
                $app->instance('meta.request', $request);
            }

            return $app->make('meta.scope');
        });
        $this->app->alias('meta', Meta::class);
    }

    public function provides(): array
    {
        return ['meta', Meta::class];
    }

    public function boot(): void
    {
        Blade::directive('setMeta', function (string $arguments): string {
            return "<?php \\KFoobar\\LaravelMeta\\Facades\\Meta::set($arguments); ?>";
        });

        Blade::directive('getMeta', function (string $arguments): string {
            return "<?php echo \\KFoobar\\LaravelMeta\\TagConstructor::escape((string) \\KFoobar\\LaravelMeta\\Facades\\Meta::get($arguments)); ?>";
        });

        Blade::directive('getTag', function (string $arguments): string {
            return "<?php echo \\KFoobar\\LaravelMeta\\Facades\\Meta::tag($arguments); ?>";
        });

        Blade::directive('hasMeta', function (string $arguments): string {
            return "<?php if (\\KFoobar\\LaravelMeta\\Facades\\Meta::has($arguments)): ?>";
        });

        Blade::directive('endhasMeta', function (): string {
            return '<?php endif; ?>';
        });
    }
}
