<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Club;
use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\MemberDues;
use App\Models\Membership;
use App\Models\Registration;
use App\Models\Reimbursement;
use App\Models\ServiceEntry;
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

    public function overview(User $user, array $filters = []): array
    {
        $events = $this->eventRows($user, $filters);
        $held = $events->where('started', true);
        $heldConfirmed = (int) $held->sum('confirmed');
        $eventIds = $events->pluck('id')->all();

        $slots = (int) VolunteerOpportunity::query()->whereIn('event_id', $eventIds)->sum('slots_needed');
        $placed = VolunteerApplication::query()
            ->where('status', VolunteerApplication::STATUS_ACCEPTED)
            ->whereIn('volunteer_opportunity_id', VolunteerOpportunity::query()->select('id')->whereIn('event_id', $eventIds))
            ->count();

        return [
            'extended' => $this->extended($user, $filters),
            'scope' => $user->isAdmin() ? 'all' : 'own',
            'pipeline' => $this->pipeline($user, $filters),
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

    private function scopedEvents(User $user, array $filters = []): Builder
    {
        return Event::query()->when(! $user->isAdmin(), fn (Builder $query) => $query->where(fn ($q) => $q->where('organizer_id', $user->id)->orWhereIn('club_id', $user->managedClubIds())))
            ->when($filters['club_id'] ?? null, fn ($q, $id) => $q->where('club_id', $id))
            ->when($filters['event_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('starts_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('starts_at', '<=', $date));
    }

    /** Proposal counts per status, for the pipeline bars. */
    private function pipeline(User $user, array $filters = []): array
    {
        $counts = $this->scopedEvents($user, $filters)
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
    private function eventRows(User $user, array $filters = []): Collection
    {
        return $this->scopedEvents($user, $filters)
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
                $capacity = $event->seatLimit();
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

    public function extended(User $user, array $filters = []): array
    {
        $eventIds = $this->scopedEvents($user, $filters)->pluck('id');
        $clubIds = $user->isAdmin() ? Club::query()->pluck('id')->all() : $user->managedClubIds();
        if (! empty($filters['club_id'])) {
            $clubIds = array_values(array_intersect($clubIds, [(int) $filters['club_id']]));
        }
        if (! empty($filters['event_id'])) {
            $clubIds = array_values(array_intersect($clubIds, $this->scopedEvents($user, $filters)->whereNotNull('club_id')->pluck('club_id')->all()));
        }
        $members = Membership::query()->whereIn('club_id', $clubIds);
        $dues = MemberDues::query()->whereHas('charge', fn ($q) => $q->whereIn('club_id', $clubIds));
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if (! empty($filters[$key])) {
                $members->whereDate('created_at', $operator, $filters[$key]);
                $dues->whereDate('created_at', $operator, $filters[$key]);
            }
        }
        $expenses = ExpenseClaim::query()->whereIn('event_id', $eventIds);
        $approvedBudgets = Budget::query()->whereIn('event_id', $eventIds)->where('status', 'approved')->with('items')->get();

        return [
            'active_memberships' => (clone $members)->where('status', 'active')->count(),
            'pending_memberships' => (clone $members)->where('status', 'pending')->count(),
            'verified_service_hours' => (float) ServiceEntry::query()->where('status', 'approved')
                ->whereHas('opportunity', fn ($q) => $q->whereIn('event_id', $eventIds))->sum('hours'),
            'dues_expected' => (clone $dues)->sum('amount'),
            'dues_collected' => (clone $dues)->where('status', 'paid')->sum('amount'),
            'approved_budgets' => BudgetItem::decimalFromCents($approvedBudgets->sum('total_cents')),
            'expenses_claimed' => (clone $expenses)->sum('amount'),
            'expenses_approved' => (clone $expenses)->whereIn('status', ['approved', 'reimbursed'])->sum('amount'),
            'reimbursements' => Reimbursement::query()->whereIn('expense_claim_id', (clone $expenses)->select('id'))->sum('amount'),
        ];
    }
}
