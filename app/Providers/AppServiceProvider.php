<?php

namespace App\Providers;

use App\Models\AgendaSession;
use App\Models\VolunteerOpportunity;
use App\Policies\AgendaPolicy;
use App\Policies\VolunteerRecruitmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // These policy names don't match their model names, so map them by hand.
        Gate::policy(AgendaSession::class, AgendaPolicy::class);
        Gate::policy(VolunteerOpportunity::class, VolunteerRecruitmentPolicy::class);
    }
}
