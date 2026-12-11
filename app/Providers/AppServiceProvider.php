<?php

namespace App\Providers;

use App\Mail\Transports\BrevoTransport;
use App\Models\Asset;
use App\Models\AssetVersion;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Policies\AssetPolicy;
use App\Policies\AssetVersionPolicy;
use App\Policies\BrandPolicy;
use App\Policies\ClientPolicy;
use App\Policies\ProjectPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (getenv('MAASIM_PROFILE') === '1' && ! app()->runningInConsole()) {
            $start = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
            $queries = 0;
            $databaseTime = 0;

            DB::listen(
                function ($query) use (&$queries, &$databaseTime) {
                    $queries++;
                    $databaseTime += $query->time;
                }
            );

            app()->terminating(
                function () use ($start, &$queries, &$databaseTime) {
                    error_log(sprintf(
                        '[PERFORMANCE] %s | Queries: %d | Database: %.2fs | Total: %.2fs',
                        request()->route()?->getName() ?? 'unknown',
                        $queries,
                        $databaseTime / 1000,
                        microtime(true) - $start
                    ));
                }
            );
        }
        Mail::extend('brevo', fn (array $config) => new BrevoTransport(config('services.brevo.key')));

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim((string) config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], false));

        VerifyEmail::createUrlUsing(function (User $user): string {
            $url = clone app('url');
            $url->useOrigin(config('app.url'));
            $url->forceScheme(parse_url((string) config('app.url'), PHP_URL_SCHEME));

            return $url->temporarySignedRoute('verification.verify', now()->addMinutes(config('auth.verification.expire', 60)), [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]);
        });

        Gate::policy(Asset::class, AssetPolicy::class);
        Gate::policy(AssetVersion::class, AssetVersionPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);

        Gate::define('view-web-assets', fn (User $user) => $user->is_active && ($user->isInternal() || $user->isClientRep()));
        Gate::define('manage-users', fn (User $user) => $user->is_active && $user->isAdmin());
        Gate::define('manage-clients', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isAccountManager()));
        Gate::define('manage-projects', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isAccountManager()));
        Gate::define('manage-tags', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isAccountManager()));
        Gate::define('view-reports', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isAccountManager()));
        Gate::define('manage-tokens', fn (User $user) => $user->is_active && ($user->isAdmin() || $user->isApiDeveloper()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        foreach (['registration' => 10, 'password-recovery' => 5, 'password-reset' => 10, 'login-ip' => 60] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)->by($request->ip()));
        }

        RateLimiter::for('password-confirm', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id.'|'.$request->ip()));
    }
}
