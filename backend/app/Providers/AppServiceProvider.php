<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Outside production, throw an error on lazy loading so N+1 queries are caught early.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Escape Markdown in names, so a student called "[Click](http://...)" cannot put a link in an email.
        Markdown::withSecuredEncoding();

        // Slow down password guessing: per account from one IP, and per IP across all accounts.
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            $tooMany = fn () => response()->json(
                ['message' => 'Too many attempts. Please wait a minute and try again.'], 429,
            );

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(20)->by('login:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
