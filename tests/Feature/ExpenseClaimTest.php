<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseClaimTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $organizer, string $status = Event::STATUS_APPROVED): Event
    {
        return Event::query()->create([
            'organizer_id' => $organizer->id,
            'club_name' => 'Tech Club',
            'title' => 'Hackathon',
            'description' => 'Desc',
            'objectives' => 'Obj',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
            'proposal_status' => $status,
        ]);
    }

    private function claim(Event $event, User $organizer, string $status = ExpenseClaim::STATUS_PENDING, string $description = 'Banner printing'): ExpenseClaim
    {
        return ExpenseClaim::query()->create([
            'event_id' => $event->id,
            'user_id' => $organizer->id,
            'description' => $description,
            'amount' => 45.50,
            'expense_date' => '2026-12-01',
            'status' => $status,
        ]);
    }

    public function test_organizer_submits_a_claim_for_an_own_approved_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer);

        $this->actingAs($organizer)->post(route('expenses.store'), [
            'event_id' => $event->id,
            'description' => 'Banner printing',
            'amount' => '45.50',
            'expense_date' => '2026-12-01',
            'receipt_reference' => 'INV-17',
        ])->assertRedirect();

        $claim = ExpenseClaim::query()->firstOrFail();
        $this->assertSame($organizer->id, $claim->user_id);
        $this->assertSame('pending', $claim->status);
        $this->assertSame('45.50', $claim->amount);
    }

    public function test_claims_are_refused_for_other_events_unapproved_events_and_bad_input(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $other = User::factory()->create(['role' => 'organizer']);
        $own = $this->event($organizer);
        $foreign = $this->event($other);
        $draft = $this->event($organizer, Event::STATUS_DRAFT);

        $payload = fn (Event $event): array => [
            'event_id' => $event->id,
            'description' => 'Banner printing',
            'amount' => '45.50',
            'expense_date' => '2026-12-01',
        ];

        $this->actingAs($organizer)->post(route('expenses.store'), $payload($foreign))->assertForbidden();
        $this->actingAs($organizer)->post(route('expenses.store'), $payload($draft))->assertForbidden();
        $this->actingAs($organizer)->post(route('expenses.store'), [...$payload($own), 'amount' => '0'])->assertSessionHasErrors('amount');
        $this->actingAs($organizer)->post(route('expenses.store'), [...$payload($own), 'expense_date' => now()->addDay()->toDateString()])->assertSessionHasErrors('expense_date');

        $this->assertDatabaseCount('expense_claims', 0);
    }

    public function test_members_cannot_reach_expense_pages(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($member)->get(route('expenses.create'))->assertForbidden();
    }

    public function test_organizers_see_only_their_own_claims_and_admins_see_all(): void
    {
        $first = User::factory()->create(['role' => 'organizer']);
        $second = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $mine = $this->claim($this->event($first), $first, description: 'Banner printing');
        $theirs = $this->claim($this->event($second), $second, description: 'Catering deposit');

        $this->actingAs($first)->get(route('expenses.index'))->assertOk()->assertSee('Banner printing')->assertDontSee('Catering deposit');
        $this->actingAs($first)->get(route('expenses.show', $theirs))->assertForbidden();
        $this->actingAs($admin)->get(route('expenses.index'))->assertSee('Banner printing')->assertSee('Catering deposit');
        $this->actingAs($admin)->get(route('expenses.show', $mine))->assertOk();
    }

    public function test_admin_approves_or_rejects_pending_claims_once(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $claim = $this->claim($this->event($organizer), $organizer);

        $this->actingAs($organizer)->post(route('expenses.review', $claim), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($admin)->post(route('expenses.review', $claim), ['decision' => 'rejected'])->assertSessionHasErrors('review_comment');

        $this->actingAs($admin)->post(route('expenses.review', $claim), ['decision' => 'approved'])
            ->assertRedirect(route('expenses.show', $claim));
        $claim->refresh();
        $this->assertSame('approved', $claim->status);
        $this->assertSame($admin->id, $claim->reviewed_by);
        $this->assertNotNull($claim->reviewed_at);

        $this->actingAs($admin)->post(route('expenses.review', $claim), ['decision' => 'rejected', 'review_comment' => 'Too late'])
            ->assertSessionHasErrors('decision');
        $this->assertSame('approved', $claim->fresh()->status);
    }

    public function test_only_approved_claims_can_be_reimbursed_and_only_once(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->event($organizer);
        $pending = $this->claim($event, $organizer);
        $approved = $this->claim($event, $organizer, ExpenseClaim::STATUS_APPROVED);

        $this->actingAs($organizer)->post(route('expenses.reimburse', $approved), ['method' => 'cash'])->assertForbidden();
        $this->actingAs($admin)->post(route('expenses.reimburse', $pending), ['method' => 'cash'])->assertSessionHasErrors('method');

        $this->actingAs($admin)->post(route('expenses.reimburse', $approved), ['method' => 'bank_transfer', 'reference' => 'TXN-9'])
            ->assertRedirect(route('expenses.show', $approved));
        $this->assertSame('reimbursed', $approved->fresh()->status);
        $this->assertDatabaseHas('reimbursements', [
            'expense_claim_id' => $approved->id,
            'method' => 'bank_transfer',
            'paid_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('expenses.reimburse', $approved), ['method' => 'cash'])->assertSessionHasErrors('method');
        $this->assertDatabaseCount('reimbursements', 1);
    }
}