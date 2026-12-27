<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Club;
use App\Models\ClubProposal;
use App\Models\ClubRole;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Membership;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LocalIntegrationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $database = (string) DB::connection()->getDatabaseName();
        if (! app()->environment(['local', 'testing']) || ! str_ends_with($database, 'clubpilot_demo.sqlite')) {
            throw new RuntimeException('Demo data requires local/testing and a separate database named clubpilot_demo.sqlite.');
        }
        $password = getenv('CLUBPILOT_DEMO_PASSWORD');
        if (! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Supply a unique local-only CLUBPILOT_DEMO_PASSWORD of at least 16 characters.');
        }
        DB::transaction(function () use ($password): void {
            $accounts = [];
            foreach (['admin' => 'admin', 'organizer' => 'organizer', 'officer' => 'member', 'treasurer' => 'member', 'member' => 'member', 'volunteer' => 'member'] as $label => $role) {
                $user = User::query()->firstOrNew(['email' => $label.'@clubpilot.example.test']);
                if ($user->exists && ($user->role !== $role || $user->name !== 'Demo '.ucfirst($label))) {
                    throw new RuntimeException('An existing account conflicts with the fictional demo identity.');
                }
                if (! $user->exists) {
                    $user->forceFill(['name' => 'Demo '.ucfirst($label), 'role' => $role, 'password' => Hash::make($password)])->save();
                }
                $accounts[$label] = $user;
            }
            $proposal = ClubProposal::query()->firstOrCreate(['user_id' => $accounts['officer']->id, 'name' => 'Demo Robotics Club'],
                ['details' => 'Fictional local demonstration club.', 'objectives' => 'Learn robotics together.', 'status' => 'approved']);
            $club = Club::query()->firstOrCreate(['club_proposal_id' => $proposal->id],
                ['name' => $proposal->name, 'details' => $proposal->details, 'objectives' => $proposal->objectives]);
            foreach (['organizer', 'officer', 'treasurer', 'member', 'volunteer'] as $label) {
                Membership::query()->firstOrCreate(['club_id' => $club->id, 'user_id' => $accounts[$label]->id],
                    ['status' => 'active', 'joined_at' => now()]);
            }
            foreach (['organizer', 'officer', 'treasurer'] as $label) {
                ClubRole::query()->firstOrCreate(['club_id' => $club->id, 'user_id' => $accounts[$label]->id, 'role' => $label]);
            }
            $event = Event::query()->firstOrCreate(['organizer_id' => $accounts['organizer']->id, 'title' => 'Demo Robotics Workshop'],
                ['club_id' => $club->id, 'club_name' => $club->name, 'description' => 'Build a small robot.', 'objectives' => 'Practice teamwork.',
                    'starts_at' => now()->addDays(2)->setTime(10, 0), 'ends_at' => now()->addDays(2)->setTime(14, 0), 'proposal_status' => 'approved', 'registration_capacity' => 2]);
            Equipment::query()->firstOrCreate(['club_id' => $club->id, 'name' => 'Demo Projector'],
                ['quantity' => 2, 'is_active' => true, 'item_condition' => 'good']);
            $opportunity = VolunteerOpportunity::query()->firstOrCreate(['event_id' => $event->id, 'title' => 'Demo welcome team'],
                ['slots_needed' => 2, 'status' => 'open', 'description' => 'Welcome attendees and prepare the room.']);
            VolunteerApplication::query()->firstOrCreate(['volunteer_opportunity_id' => $opportunity->id, 'user_id' => $accounts['volunteer']->id],
                ['status' => 'accepted', 'reviewed_at' => now()]);
            $announcement = Announcement::query()->firstOrCreate(['author_id' => $accounts['organizer']->id, 'title' => 'Welcome to the local demonstration'],
                ['body' => 'These are fictional accounts and data for the ClubPilot demonstration.', 'club_id' => $club->id, 'audience' => 'all']);
            app(NotificationService::class)->notifyAnnouncement($announcement);
        });
    }
}
