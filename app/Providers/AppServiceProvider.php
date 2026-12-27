<?php

namespace App\Providers;

use App\Models\Batch;
use App\Models\Course;
use App\Models\CrmLead;
use App\Models\Enrollment;
use App\Models\Role;
use App\Policies\BatchPolicy;
use App\Policies\CoursePolicy;
use App\Policies\CrmLeadPolicy;
use App\Policies\EnrollmentPolicy;
use App\Policies\RolePolicy;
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
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Batch::class, BatchPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(CrmLead::class, CrmLeadPolicy::class);
    }
}
