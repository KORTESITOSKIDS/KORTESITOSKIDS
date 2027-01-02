<?php

namespace App\Providers;

use App\Http\Responses\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::addNamespace('emails', app_path('Mail'));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by('minute|'.$request->ip()),
            Limit::perDay(20)->by('day|'.$request->ip())
                ->response(fn () => ApiResponse::error('Hiciste demasiados registros hoy. Inténtalo mañana.', 429)),
        ]);

        RateLimiter::for('email-check', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('google', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(10)->by('minute|'.$request->ip()),
            Limit::perDay(10)->by('day|'.$request->ip())
                ->response(fn () => ApiResponse::error('Pediste demasiados enlaces hoy. Inténtalo mañana.', 429)),
        ]);

        RateLimiter::for('password', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('invitation', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('account-password', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));

        // A visit asks once per tab: five an hour keep one visitor from spending the day's Google quota.
        RateLimiter::for('reviews', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        // The booking screen asks for days and times on every tap; this keeps one connection from flooding them.
        RateLimiter::for('booking', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Provisional (RQ-09, open question 2): the session stops repeated taps; the IP, whoever clears cookies to hold many times.
        RateLimiter::for('booking-hold', fn (Request $request) => [
            Limit::perMinute(10)->by('session|'.($request->hasSession() ? $request->session()->getId() : '').'|'.$request->ip()),
            Limit::perMinute(30)->by('ip|'.$request->ip()),
        ]);

        // Provisional too: confirming counts apart, so a client fixing a typo doesn't use up their holds.
        RateLimiter::for('booking-confirm', fn (Request $request) => [
            Limit::perMinute(10)->by('session|'.($request->hasSession() ? $request->session()->getId() : '').'|'.$request->ip()),
            Limit::perMinute(30)->by('ip|'.$request->ip()),
        ]);

        RateLimiter::for('verification', fn (Request $request) => [
            Limit::perMinute(10)->by('session|'.($request->hasSession() ? $request->session()->getId() : '').'|'.$request->ip()),
            Limit::perMinute(30)->by('ip|'.$request->ip()),
        ]);
    }
}
