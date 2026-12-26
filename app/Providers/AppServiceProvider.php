<?php

namespace App\Providers;
<<<<<<< HEAD

use App\Models\AgendaSession;
use App\Policies\AgendaPolicy;
=======
use App\Models\VolunteerOpportunity;
use App\Policies\VolunteerRecruitmentPolicy;
>>>>>>> origin/feature/f15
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
<<<<<<< HEAD
        // Every other policy is found by Laravel's naming convention. The agenda
        // policy is named after the feature rather than the AgendaSession model,
        // so it has to be mapped by hand.
        Gate::policy(AgendaSession::class, AgendaPolicy::class);
=======
        Gate::policy(VolunteerOpportunity::class, VolunteerRecruitmentPolicy::class);
>>>>>>> origin/feature/f15
    }
}
