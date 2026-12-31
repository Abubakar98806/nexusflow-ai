<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Support\WorkspaceContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(
            WorkspaceContext::class,
            fn (): WorkspaceContext => new WorkspaceContext(enforcing: ! $this->app->runningInConsole()),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // Answers and workflow runs may call paid or external services.
        RateLimiter::for('ai', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('ai:'.$request->user()?->getAuthIdentifier()));

        // One busy sender must not use up the allowance of the others.
        RateLimiter::for('hooks', fn (Request $request): array => [
            Limit::perMinute(60)->by('hook:'.$request->route('token')),
            Limit::perMinute(120)->by('ip:'.$request->ip()),
        ]);

        // Per account as well as per address, so rotating IPs does not help a password guesser.
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');

            return [
                Limit::perMinute(10)->by('email:'.(is_string($email) ? Str::lower(trim($email)) : '')),
                Limit::perMinute(30)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('onboarding', fn (Request $request): Limit => Limit::perMinutes(10, 10)->by($request->ip()));
    }
}
