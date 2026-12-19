<?php

namespace App\Providers;

use App\Contracts\RecommendationEngineInterface;
use App\Services\RuleBasedRecommendationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RecommendationEngineInterface::class, RuleBasedRecommendationService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request): Limit {
            $identifier = $request->user()?->id
                ?? strtolower(trim((string) $request->input('email', 'guest')));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('suggest', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(60)->by($identifier);
        });
    }
}
