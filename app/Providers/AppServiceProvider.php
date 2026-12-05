<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale(config('app.locale'));

        Blade::directive('money', function (string $expression) {
            return "<?php echo e(\\App\\Support\\Money::format({$expression})); ?>";
        });

        Blade::directive('moneyRaw', function (string $expression) {
            return "<?php echo \\App\\Support\\Money::format({$expression}); ?>";
        });

        Blade::directive('datetimefr', function (string $expression) {
            return "<?php echo e(optional({$expression})->format('d/m/Y à H:i')); ?>";
        });

        Blade::directive('datefr', function (string $expression) {
            return "<?php echo e(optional({$expression})->format('d/m/Y')); ?>";
        });

        Blade::if('admin', fn () => auth()->check() && auth()->user()->isAdmin());
    }
}
