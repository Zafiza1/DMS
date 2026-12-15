<?php

namespace App\Providers;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Policies\FleetPolicy;
use App\Domain\Identity\Admin\Console\CloseSetupMode;
use App\Domain\Identity\Admin\Console\ExpireRoleChanges;
use App\Domain\Identity\Admin\Policies\RoleChangePolicy;
use App\Domain\Identity\Admin\Policies\UserAdminPolicy;
use App\Domain\Identity\Auth\TokenValidity;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Policies\LocationPolicy;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Policies\CargoCompatibilityRulePolicy;
use App\Domain\Planning\Policies\DistributionPlanPolicy;
use App\Domain\Planning\Policies\PlanChangeRequestPolicy;
use App\Domain\Planning\Policies\TripPolicy;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Policies\ReadinessPolicy;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Policies\DistributionRequestPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        // T-044 review F1: a guarded or unknown attribute passed to fill()/create() must fail loudly in dev and tests.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Sanctum::authenticateAccessTokensUsing(TokenValidity::check(...));

        Gate::policy(DistributionRequest::class, DistributionRequestPolicy::class);
        Gate::policy(DistributionPlan::class, DistributionPlanPolicy::class);
        Gate::policy(PlanChangeRequest::class, PlanChangeRequestPolicy::class);
        Gate::policy(Trip::class, TripPolicy::class);
        Gate::policy(CargoCompatibilityRule::class, CargoCompatibilityRulePolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Vehicle::class, FleetPolicy::class);
        Gate::policy(CrewMember::class, FleetPolicy::class);
        foreach ([ChecklistItem::class, ChecklistItemChange::class, TripChecklist::class, TripCheckIn::class, TripLoadingCheck::class] as $readinessModel) {
            Gate::policy($readinessModel, ReadinessPolicy::class); // T-067: class-level readiness permissions
        }
        // Global for `User`: owned by the admin feature (see the UserAdminPolicy docblock, SEC-T053-09).
        Gate::policy(User::class, UserAdminPolicy::class);
        Gate::policy(RoleChangeRequest::class, RoleChangePolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([CloseSetupMode::class, ExpireRoleChanges::class]);
        }
    }
}
