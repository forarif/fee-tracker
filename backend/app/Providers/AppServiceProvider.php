<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Outside production, throw an error on lazy loading so N+1 queries are caught early.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
