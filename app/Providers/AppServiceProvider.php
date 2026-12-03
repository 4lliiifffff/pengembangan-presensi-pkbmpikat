<?php

namespace App\Providers;

use App\Models\Kelas;
use App\Support\Branding;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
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
        // Fallback kompatibilitas lintas OS (Linux case-sensitive vs Windows) untuk model Kelas
        if (! class_exists(Kelas::class, false)) {
            $upperPath = app_path('Models/Kelas.php');
            $lowerPath = app_path('Models/kelas.php');

            if (is_file($upperPath)) {
                require_once $upperPath;
            } elseif (is_file($lowerPath)) {
                require_once $lowerPath;
            }

            if (! class_exists(Kelas::class, false) && class_exists('App\Models\kelas', false)) {
                class_alias('App\Models\kelas', Kelas::class);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isLocalHost = in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1'], true);
        if (! $isLocalHost && (request()->isSecure() || str_starts_with((string) config('app.url'), 'https://'))) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.custom');
        Paginator::defaultSimpleView('vendor.pagination.custom');
        Carbon::setLocale(config('app.locale', 'id'));
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));

        View::composer('*', function ($view) {
            $view->with([
                'brandName' => Branding::name(),
                'brandShortName' => Branding::shortName(),
                'brandCity' => Branding::city(),
                'brandAddress' => Branding::address(),
                'brandFaviconUrl' => Branding::faviconUrl(),
                'brandFaviconType' => Branding::faviconMimeType(),
                'brandLogoUrl' => Branding::logoUrl(),
            ]);
        });

        RateLimiter::for('push-test', function (Request $request) {
            $key = 'push-test|'.($request->user()?->id ?: $request->ip());

            return Limit::perMinute(6)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = max(1, (int) ($headers['Retry-After'] ?? 60));

                return response()->json([
                    'status' => 'rate_limited',
                    'message' => "Terlalu banyak percobaan pengiriman notifikasi uji coba. Silakan tunggu {$retryAfter} detik sebelum mencoba lagi.",
                    'retry_after' => $retryAfter,
                ], 429, $headers);
            });
        });

        RateLimiter::for('login', function (Request $request) {
            $username = strtolower((string) ($request->input('username') ?? $request->input('email') ?? ''));
            $key = $username ? $username.'|'.$request->ip() : $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.',
                    ], 429, $headers);
                }

                return back()
                    ->withInput($request->only('username', 'email'))
                    ->with('warning', 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.')
                    ->withHeaders($headers);
            });
        });
    }
}
