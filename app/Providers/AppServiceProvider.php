<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        // Rate limit buckets (Rules R58)
        RateLimiter::for('login-tenant', function (Request $request) {
            $slug = strtolower((string) $request->route('slug'));
            $username = strtolower(trim((string) $request->input('username')));

            return [
                Limit::perMinute(10)->by("login:{$slug}:{$username}:{$request->ip()}"),
                Limit::perMinute(1000)->by("login-ip:{$request->ip()}"),
            ];
        });

        RateLimiter::for('login-platform', function (Request $request) {
            $username = strtolower(trim((string) $request->input('username')));

            return [
                Limit::perMinute(10)->by("platform-login:{$username}:{$request->ip()}"),
                Limit::perMinute(100)->by("platform-login-ip:{$request->ip()}"),
            ];
        });

        RateLimiter::for('attempt-save', function (Request $request) {
            $attempt = $request->route('attempt');
            $key = is_object($attempt) ? $attempt->id : (string) $attempt;

            return Limit::perMinute(120)->by("attempt-save:{$key}");
        });

        RateLimiter::for('attempt-read', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(60)->by("attempt-read:{$userId}");
        });

        RateLimiter::for('upload-init', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(10)->by("upload-init:{$userId}");
        });

        RateLimiter::for('admin-actions', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(30)->by("admin-actions:{$userId}");
        });
    }
}
