<?php

namespace App\Providers;

use App\Domain\Field\Auth\Policies\FieldDevicePolicy;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Reviews\Policies\FieldEventReviewPolicy;
use App\Domain\Field\Uploads\Policies\TripEvidencePolicy;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Policies\FleetPolicy;
use App\Domain\Identity\Admin\Console\BootstrapAdmins;
use App\Domain\Identity\Admin\Console\CloseSetupMode;
use App\Domain\Identity\Admin\Console\ExpireRoleChanges;
use App\Domain\Identity\Admin\Console\RenameUser;
use App\Domain\Identity\Admin\Console\ResetPassword;
use App\Domain\Identity\Admin\Policies\RoleChangePolicy;
use App\Domain\Identity\Admin\Policies\UserAdminPolicy;
use App\Domain\Identity\Auth\TokenValidity;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Integrations\Erp\Console\ReportErpDeliveries;
use App\Domain\Integrations\Erp\Console\RunErpMasterSync;
use App\Domain\Integrations\Erp\Console\RunErpSync;
use App\Domain\Integrations\Erp\Policies\ErpConnectionPolicy;
use App\Domain\Integrations\Erp\Policies\ErpSyncPolicy;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Policies\LocationPolicy;
use App\Domain\MasterData\Models\Customer;
use App\Domain\MasterData\Models\Employee;
use App\Domain\MasterData\Policies\CustomerPolicy;
use App\Domain\MasterData\Policies\EmployeePolicy;
use App\Domain\Notifications\Services\WorkflowNotifier;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Changes\Events\PlanChangeRequested;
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
use App\Domain\Readiness\Models\TripLoadingLine;
use App\Domain\Readiness\Policies\ReadinessPolicy;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Policies\DistributionRequestPolicy;
use App\Models\User;
use App\Support\Language\TranslatedValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use RuntimeException;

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
        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new TranslatedValidator($translator, $data, $rules, $messages, $attributes));
        self::refuseDebugInProduction($this->app->isProduction(), (bool) config('app.debug'));
        // T-086 SR-75: production links are always https (TLS ends at the proxy; TRUSTED_PROXIES passes the scheme).
        // An http APP_URL is logged, not fatal: the GCP deploy sets the URL only after the first rollout.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            if (! str_starts_with((string) config('app.url'), 'https://')) {
                Log::channel('security')->warning('APP_URL is not https in production', ['app_url' => config('app.url')]);
            }
        }

        // T-044 review F1: a guarded or unknown attribute passed to fill()/create() must fail loudly in dev and tests.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        RateLimiter::for('field-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip().'|'.mb_strtolower(trim((string) $request->input('username')))));

        Sanctum::authenticateAccessTokensUsing(TokenValidity::check(...));

        Gate::policy(DistributionRequest::class, DistributionRequestPolicy::class);
        Gate::policy(DistributionPlan::class, DistributionPlanPolicy::class);
        Gate::policy(PlanChangeRequest::class, PlanChangeRequestPolicy::class);
        Gate::policy(Trip::class, TripPolicy::class);
        Gate::policy(FieldUpload::class, TripEvidencePolicy::class);
        Gate::policy(FieldEventReview::class, FieldEventReviewPolicy::class);
        Gate::policy(CargoCompatibilityRule::class, CargoCompatibilityRulePolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Vehicle::class, FleetPolicy::class);
        Gate::policy(CrewMember::class, FleetPolicy::class);
        foreach ([ChecklistItem::class, ChecklistItemChange::class, TripChecklist::class, TripCheckIn::class, TripLoadingCheck::class, TripLoadingLine::class] as $readinessModel) {
            Gate::policy($readinessModel, ReadinessPolicy::class); // T-067: class-level readiness permissions
        }
        // Global for `User`: owned by the admin feature (see the UserAdminPolicy docblock, SEC-T053-09).
        Gate::policy(User::class, UserAdminPolicy::class);
        Gate::policy(RoleChangeRequest::class, RoleChangePolicy::class);
        Gate::policy(ErpConnection::class, ErpConnectionPolicy::class);
        Gate::policy(ErpSyncRun::class, ErpSyncPolicy::class);
        Gate::policy(FieldDevice::class, FieldDevicePolicy::class);

        // T-010: in-app notifications for controlled plan changes (the events fire after commit).
        Event::listen(PlanChangeRequested::class, fn (PlanChangeRequested $e) => $this->app->make(WorkflowNotifier::class)->changeRequested($e->change));
        Event::listen(PlanChangeDecided::class, fn (PlanChangeDecided $e) => $this->app->make(WorkflowNotifier::class)->changeDecided($e->change));

        if ($this->app->runningInConsole()) {
            $this->commands([BootstrapAdmins::class, CloseSetupMode::class, ExpireRoleChanges::class, RenameUser::class, ResetPassword::class, ReportErpDeliveries::class, RunErpMasterSync::class, RunErpSync::class]);
        }
    }

    /**
     * S3 security review F3 (RC-3): with debug on, a 500 response carries the exception message, which for a
     * QueryException holds the SQL and its bound values. Production must never boot that way.
     *
     * @throws RuntimeException when the environment is production and debug is on
     */
    public static function refuseDebugInProduction(bool $isProduction, bool $debug): void
    {
        if ($isProduction && $debug) {
            throw new RuntimeException('APP_DEBUG must be false when APP_ENV=production');
        }
    }
}
