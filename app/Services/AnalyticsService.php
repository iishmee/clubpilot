<?php

namespace App\Services;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AnalyticsService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
    private const PIPELINE = [
    Event::STATUS_DRAFT => 'Draft',
    Event::STATUS_PENDING_REVIEW => 'Pending review',
    Event::STATUS_REVISION_REQUESTED => 'Revision requested',
    Event::STATUS_APPROVED => 'Approved',
    Event::STATUS_REJECTED => 'Rejected',
    ];


    public function overview(User $user): array
    {
        $events = $this->eventRows($user);
        $held = $events->where('started', true);
        $heldConfirmed = (int) $held->sum('confirmed');
        $eventIds = $events->pluck('id')->all();

        $slots = (int) VolunteerOpportunity::query()->whereIn('event_id', $eventIds)->sum('slots_needed');
        $placed = VolunteerApplication::query()
            ->where('status', VolunteerApplication::STATUS_ACCEPTED)
            ->whereIn('volunteer_opportunity_id', VolunteerOpportunity::query()->select('id')->whereIn('event_id', $eventIds))
            ->count();

        return [
            'scope' => $user->isAdmin() ? 'all' : 'own',
            'pipeline' => $this->pipeline($user),
            'totals' => [
                'events' => $events->count(),
                'upcoming' => $events->where('started', false)->count(),
                'held' => $held->count(),
                'confirmed' => (int) $events->sum('confirmed'),
                'waitlisted' => (int) $events->sum('waitlisted'),
                'cancelled' => (int) $events->sum('cancelled'),
                'attended' => (int) $events->sum('attended'),
                'attendance_rate' => $heldConfirmed > 0 ? round($held->sum('attended') / $heldConfirmed * 100, 1) : null,
                'volunteer_slots' => $slots,
                'volunteers_placed' => $placed,
            ],
            'clubs' => $this->clubRows($events),
            'events' => $events->take(15)->values(),
        ];
    }

    private function scopedEvents(User $user): Builder
    {
        return Event::query()->when(! $user->isAdmin(), fn (Builder $query) => $query->where('organizer_id', $user->id));
    }

    /** Proposal counts per status, for the pipeline bars. */
    private function pipeline(User $user): array
    {
        $counts = $this->scopedEvents($user)
            ->selectRaw('proposal_status, count(*) as total')
            ->groupBy('proposal_status')
            ->pluck('total', 'proposal_status');

        $total = (int) $counts->sum();

        $stages = collect(self::PIPELINE)->map(fn (string $label, string $status): array => [
            'label' => $label,
            'count' => (int) ($counts[$status] ?? 0),
            'percent' => $total > 0 ? (int) round(($counts[$status] ?? 0) / $total * 100) : 0,
        ])->values()->all();

        return ['total' => $total, 'stages' => $stages];
    }

    /** One row per approved event with its registration and check-in numbers. */
    private function eventRows(User $user): Collection
    {
        return $this->scopedEvents($user)
            ->where('proposal_status', Event::STATUS_APPROVED)
            ->withCount([
                'registrations as confirmed_count' => fn (Builder $query) => $query->where('status', Registration::STATUS_CONFIRMED),
                'registrations as waitlisted_count' => fn (Builder $query) => $query->where('status', Registration::STATUS_WAITLISTED),
                'registrations as cancelled_count' => fn (Builder $query) => $query->where('status', Registration::STATUS_CANCELLED),
                'attendances as attended_count',
            ])
            ->orderByDesc('starts_at')
            ->get()
            ->map(function (Event $event): array {
                $confirmed = (int) $event->confirmed_count;
                $attended = (int) $event->attended_count;
                $capacity = $event->registration_capacity;
                $started = $event->starts_at !== null && $event->starts_at->isPast();

                return [
                    'id' => $event->id,
                    'title' => $event->title ?: 'Untitled event',
                    'club' => $event->club_name ?: 'No club',
                    'starts_at' => $event->starts_at,
                    'capacity' => $capacity,
                    'confirmed' => $confirmed,
                    'waitlisted' => (int) $event->waitlisted_count,
                    'cancelled' => (int) $event->cancelled_count,
                    'attended' => $attended,
                    'started' => $started,
                    'fill_rate' => $capacity ? round($confirmed / $capacity * 100, 1) : null,
                    // Same definition as the check-in desk: checked in / confirmed.
                    'attendance_rate' => $started && $confirmed > 0 ? round($attended / $confirmed * 100, 1) : null,
                ];
            });
    }

    /** Club performance: the event rows grouped by club name. */
    private function clubRows(Collection $events): Collection
    {
        return $events->groupBy('club')->map(function (Collection $group, $club): array {
            $held = $group->where('started', true);
            $heldConfirmed = (int) $held->sum('confirmed');

            return [
                'club' => (string) $club,
                'events' => $group->count(),
                'confirmed' => (int) $group->sum('confirmed'),
                'attended' => (int) $group->sum('attended'),
                'attendance_rate' => $heldConfirmed > 0 ? round($held->sum('attended') / $heldConfirmed * 100, 1) : null,
            ];
        })->sortByDesc('confirmed')->values();
    }
}
