<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The day after the events below, so they count as held.
        $this->travelTo(Carbon::parse('2027-03-11 09:00'));
    }

    private function event(User $organizer, array $overrides = []): Event
    {
        return Event::query()->create([
            'organizer_id' => $organizer->id,
            'club_name' => 'Science Club',
            'title' => 'Science Fair',
            'description' => 'A student event.',
            'objectives' => 'Share science.',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => 10,
            ...$overrides,
        ]);
    }

    private function register(Event $event, int $confirmed, int $waitlisted = 0, int $cancelled = 0, int $attended = 0): void
    {
        $now = now();
        $make = function (string $status) use ($event, $now): int {
            $user = User::factory()->create();
            DB::table('registrations')->insert([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => $status,
                'registered_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $user->id;
        };

        $confirmedIds = [];
        for ($i = 0; $i < $confirmed; $i++) {
            $confirmedIds[] = $make('confirmed');
        }
        for ($i = 0; $i < $waitlisted; $i++) {
            $make('waitlisted');
        }
        for ($i = 0; $i < $cancelled; $i++) {
            $make('cancelled');
        }

        foreach (array_slice($confirmedIds, 0, $attended) as $userId) {
            DB::table('attendances')->insert([
                'event_id' => $event->id,
                'user_id' => $userId,
                'checked_in_at' => $now,
                'method' => 'manual',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function test_guests_and_members_cannot_view_analytics(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->get(route('analytics.index'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('analytics.index'))->assertForbidden();
    }

    public function test_rates_and_totals_are_calculated_from_registrations_and_check_ins(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer);
        $this->register($event, confirmed: 4, waitlisted: 2, cancelled: 1, attended: 3);

        $this->actingAs($organizer)->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Science Fair')
            ->assertSee('75%')
            ->assertSee('4 / 10')
            ->assertViewHas('analytics', function (array $analytics): bool {
                $row = $analytics['events']->first();

                return $analytics['totals']['events'] === 1
                    && $analytics['totals']['held'] === 1
                    && $analytics['totals']['confirmed'] === 4
                    && $analytics['totals']['waitlisted'] === 2
                    && $analytics['totals']['cancelled'] === 1
                    && $analytics['totals']['attended'] === 3
                    && $analytics['totals']['attendance_rate'] === 75.0
                    && $row['fill_rate'] === 40.0
                    && $row['attendance_rate'] === 75.0;
            });
    }

    public function test_organizers_see_only_their_events_and_admins_see_everything(): void
    {
        $first = User::factory()->create(['role' => 'organizer']);
        $second = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->event($first, ['title' => 'Robotics Night', 'club_name' => 'Robotics Club']);
        $this->event($second, ['title' => 'Chess Open', 'club_name' => 'Chess Club']);

        $this->actingAs($first)->get(route('analytics.index'))
            ->assertOk()->assertSee('Robotics Night')->assertDontSee('Chess Open');
        $this->actingAs($admin)->get(route('analytics.index'))
            ->assertOk()->assertSee('Robotics Night')->assertSee('Chess Open');
    }

    public function test_clubs_are_grouped_and_unapproved_events_are_left_out_of_the_figures(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $one = $this->event($organizer, ['title' => 'Fair One']);
        $two = $this->event($organizer, ['title' => 'Fair Two']);
        $this->event($organizer, ['title' => 'Hidden Draft', 'proposal_status' => Event::STATUS_DRAFT]);
        $this->register($one, confirmed: 3, attended: 3);
        $this->register($two, confirmed: 2, attended: 1);

        $this->actingAs($organizer)->get(route('analytics.index'))
            ->assertOk()
            ->assertDontSee('Hidden Draft')
            ->assertViewHas('analytics', function (array $analytics): bool {
                $club = $analytics['clubs']->firstWhere('club', 'Science Club');

                return $analytics['pipeline']['total'] === 3
                    && $analytics['totals']['events'] === 2
                    && $analytics['clubs']->count() === 1
                    && $club['events'] === 2
                    && $club['confirmed'] === 5
                    && $club['attended'] === 4
                    && $club['attendance_rate'] === 80.0;
            });
    }

    public function test_events_without_registrations_show_no_attendance_rate(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $this->event($organizer);

        $this->actingAs($organizer)->get(route('analytics.index'))
            ->assertOk()
            ->assertViewHas('analytics', fn (array $analytics): bool => $analytics['totals']['attendance_rate'] === null
                && $analytics['events']->first()['attendance_rate'] === null);
    }
}