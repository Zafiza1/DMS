<?php

namespace App\Providers;

use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Policies\DistributionRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(DistributionRequest::class, DistributionRequestPolicy::class);
    }
}
