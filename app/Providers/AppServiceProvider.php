<?php

namespace App\Providers;

use App\Contracts\RecommendationEngineInterface;
use App\Models\Competition;
use App\Models\Interest;
use App\Models\Skill;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Observers\AuditActivityObserver;
use App\Services\RuleBasedRecommendationService;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('auth', function (Request $request): array {
            $rawEmail = $request->input('email', 'guest');
            $emailPart = is_string($rawEmail) ? strtolower(trim($rawEmail)) : 'guest';
            $identifier = $request->user()?->id ?? ($emailPart !== '' ? $emailPart : 'guest');

            return [
                Limit::perMinute(5)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(25)->by('ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('otp-send', function (Request $request): array {
            $rawEmail = $request->input('email');
            if (! is_string($rawEmail) || trim($rawEmail) === '') {
                $rawEmail = $request->hasSession() ? $request->session()->get('password_reset.email', 'guest') : 'guest';
            }

            $emailKey = is_string($rawEmail) && trim($rawEmail) !== ''
                ? strtolower(trim($rawEmail))
                : 'guest';

            return [
                Limit::perMinutes(10, 3)->by('otp-send|email|'.$emailKey),
                Limit::perMinutes(15, 10)->by('otp-send|ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request): array {
            $rawEmail = $request->hasSession() ? $request->session()->get('password_reset.email') : null;
            if (! is_string($rawEmail) || trim($rawEmail) === '') {
                $rawEmail = $request->input('email', 'guest');
            }

            $emailKey = is_string($rawEmail) && trim($rawEmail) !== ''
                ? strtolower(trim($rawEmail))
                : 'guest';

            return [
                Limit::perMinute(5)->by('otp-verify|'.$emailKey.'|'.$request->ip()),
                Limit::perMinutes(5, 20)->by('otp-verify|ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('suggest', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(60)->by($identifier);
        });

        RateLimiter::for('chat', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(30)->by('chat|'.$identifier);
        });

        RateLimiter::for('recruitment', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(20)->by('recruitment|'.$identifier);
        });

        RateLimiter::for('uploads', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(10)->by('uploads|'.$identifier);
        });

        View::composer('layouts.app', AppLayoutComposer::class);

        // TASK-051: Audit trail observer pada model domain kritikal (NFR-06)
        Competition::observe(AuditActivityObserver::class);
        Team::observe(AuditActivityObserver::class);
        TeamMember::observe(AuditActivityObserver::class);
        User::observe(AuditActivityObserver::class);
        Skill::observe(AuditActivityObserver::class);
        Interest::observe(AuditActivityObserver::class);
    }
}
