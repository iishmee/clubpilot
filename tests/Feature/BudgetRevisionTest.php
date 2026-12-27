<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Club;
use App\Models\ClubRole;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Shift;
use App\Models\User;
use App\Models\VolunteerOpportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_requested_budget_revision_can_correct_items_but_approved_budget_is_immutable(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::factory()->create(['organizer_id' => $owner->id, 'title' => 'Workshop', 'proposal_status' => 'approved']);
        $budget = Budget::factory()->create(['event_id' => $event->id, 'created_by' => $owner->id]);
        $item = BudgetItem::factory()->create(['budget_id' => $budget->id, 'description' => 'Parts', 'quantity' => 10, 'unit_cost' => '5.00']);
        $this->actingAs($owner)->post(route('budgets.submit', $budget))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('budgets.review', $budget), ['decision' => 'revision_requested', 'feedback' => 'Reduce quantities.'])->assertRedirect()->assertSessionHasNoErrors();
        $data = ['description' => 'Parts', 'quantity' => 3, 'unit_cost' => '5.25'];
        $this->actingAs(User::factory()->create(['role' => 'organizer']))->put(route('budgets.items.update', [$budget, $item]), $data)->assertForbidden();
        $this->actingAs($owner)->put(route('budgets.items.update', [$budget, $item]), [...$data, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->put(route('budgets.items.update', [$budget, $item]), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(15.75, $budget->fresh()->total_amount);
        $otherBudget = Budget::factory()->create(['event_id' => Event::factory()->create(['organizer_id' => $owner->id])->id, 'created_by' => $owner->id]);
        $otherItem = BudgetItem::factory()->create(['budget_id' => $otherBudget->id, 'description' => 'Other', 'quantity' => 1, 'unit_cost' => '1.00']);
        $this->put(route('budgets.items.update', [$budget, $otherItem]), $data)->assertNotFound();
        $this->get(route('budgets.show', $budget))->assertOk()->assertSee('Revise budget items');
        $this->post(route('budgets.submit', $budget))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('budgets.review', $budget), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->put(route('budgets.items.update', [$budget, $item]), $data)->assertStatus(409);
        $this->delete(route('budgets.items.destroy', [$budget, $item]))->assertStatus(409);
        $this->assertDatabaseCount('budget_reviews', 2);
    }

    public function test_equipment_edit_form_renders_and_enforces_inventory_validation_and_club_access(): void
    {
        $club = Club::factory()->create(['name' => 'Robotics']);
        $officer = User::factory()->create(['role' => 'member']);
        ClubRole::factory()->create(['club_id' => $club->id, 'user_id' => $officer->id, 'role' => 'officer']);
        $equipment = Equipment::factory()->create(['club_id' => $club->id, 'name' => 'Projector', 'quantity' => 2, 'is_active' => true]);
        $this->actingAs($officer)->get(route('equipment.edit', $equipment))->assertOk()->assertSee('Projector');
        $data = ['name' => 'Updated projector', 'quantity' => 3, 'item_condition' => 'good'];
        $this->put(route('equipment.update', $equipment), [...$data, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->put(route('equipment.update', $equipment), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Updated projector', $equipment->fresh()->name);
        $this->actingAs(User::factory()->create(['role' => 'member']))->get(route('equipment.edit', $equipment))->assertForbidden();
    }

    public function test_shift_duties_are_validated_saved_and_displayed(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['organizer_id' => $owner->id, 'title' => 'Workshop', 'proposal_status' => 'approved']);
        $opportunity = VolunteerOpportunity::factory()->create(['event_id' => $event->id, 'title' => 'Welcome team', 'slots_needed' => 2, 'status' => 'open']);
        $this->actingAs($owner)->post(route('shifts.store', $opportunity), ['title' => 'Morning', 'duties' => 'Prepare badges and welcome attendees.',
            'starts_at' => now()->addDay()->toDateTimeString(), 'ends_at' => now()->addDay()->addHour()->toDateTimeString(), 'capacity' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $shift = Shift::query()->firstOrFail();
        $this->assertSame('Prepare badges and welcome attendees.', $shift->duties);
        $this->get(route('shifts.index', $opportunity))->assertOk()->assertSee($shift->duties);
    }

    public function test_large_budget_totals_keep_exact_decimal_cents(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['organizer_id' => $owner->id]);
        $budget = Budget::factory()->create(['event_id' => $event->id, 'created_by' => $owner->id]);
        BudgetItem::factory()->create(['budget_id' => $budget->id, 'description' => 'Bulk materials', 'quantity' => 999999, 'unit_cost' => '99999999.99']);
        $this->assertSame('99999899990000.01', $budget->fresh()->total_amount);
    }
}
