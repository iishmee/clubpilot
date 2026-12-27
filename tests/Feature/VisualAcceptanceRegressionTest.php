<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisualAcceptanceRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_layout_renders_existing_success_flash_messages(): void
    {
        $user = User::factory()->create(['role' => 'member']);
        $this->actingAs($user)->withSession(['success' => 'Membership application approved successfully.'])
            ->get(route('dashboard'))->assertOk()->assertSee('Membership application approved successfully.');
    }

    public function test_shared_layout_keeps_status_flash_precedence(): void
    {
        $user = User::factory()->create(['role' => 'member']);
        $this->actingAs($user)->withSession(['status' => 'Primary status message.', 'success' => 'Older success message.'])
            ->get(route('dashboard'))->assertOk()->assertSee('Primary status message.')->assertDontSee('Older success message.');
    }

    public function test_approved_budget_hides_unavailable_mutation_controls(): void
    {
        $user = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['organizer_id' => $user->id, 'title' => 'Workshop', 'proposal_status' => 'approved']);
        $budget = Budget::factory()->create(['event_id' => $event->id, 'created_by' => $user->id, 'status' => 'approved']);
        $this->actingAs($user)->get(route('budgets.show', $budget))->assertOk()
            ->assertDontSee('Add Expense Item')->assertDontSee('Delete Budget')->assertSee('Approval status: Approved');
    }

    public function test_draft_budget_keeps_authorized_mutation_controls(): void
    {
        $user = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['organizer_id' => $user->id, 'title' => 'Workshop', 'proposal_status' => 'approved']);
        $budget = Budget::factory()->create(['event_id' => $event->id, 'created_by' => $user->id, 'status' => 'draft']);
        $this->actingAs($user)->get(route('budgets.show', $budget))->assertOk()->assertSee('Add Expense Item')->assertSee('Delete Budget');
    }
}
