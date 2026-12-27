<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Services\BudgetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    /**
     * Display a listing of budgets.
     */
    public function index()
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            // Admins can view all budgets.
            $budgets = Budget::with(['event', 'creator', 'items'])
                ->latest()
                ->get();
        } elseif ($user->isOrganizer()) {
            // Organizers can view budgets for their own events.
            $budgets = Budget::with(['event', 'creator', 'items'])
                ->whereHas('event', function ($query) use ($user) {
                    $query->where('organizer_id', $user->id);
                })
                ->latest()
                ->get();
        } else {
            abort(403, 'You are not authorized to view budgets.');
        }

        return view('budgets.index', compact('budgets'));
    }

    public function create()
    {
        $user = auth()->user();

        if (! $user->isOrganizer()) {
            abort(403, 'Only organizers can create budgets.');
        }

        $events = $user->events()
            ->whereIn('proposal_status', ['approved'])
            ->whereDoesntHave('budget')
            ->get();

        return view('budgets.create', compact('events'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if (! $user->isOrganizer()) {
            abort(403, 'Only organizers can create budgets.');
        }

        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $event = $user->events()
            ->where('id', $validated['event_id'])
            ->where('proposal_status', 'approved')
            ->firstOrFail();

        if ($event->budget()->exists()) {
            return back()->withErrors([
                'event_id' => 'A budget already exists for this event.',
            ]);
        }

        $budget = Budget::create([
            'event_id' => $event->id,
            'created_by' => $user->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('budgets.show', $budget)
            ->with('status', 'Budget created successfully.');
    }

    public function show(string $id)
    {
        $budget = Budget::with(['event', 'creator', 'items'])
            ->findOrFail($id);

        $user = auth()->user();

        if (
            ! $user->isAdmin() &&
            (! $user->isOrganizer() || $budget->event->organizer_id != $user->id)
        ) {
            abort(403, 'You are not authorized to view this budget.');
        }

        return view('budgets.show', compact('budget'));
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id)
    {
        //
    }

    public function destroy(string $id)
    {
        $budget = Budget::with('event')->findOrFail($id);

        $user = auth()->user();

        if (
            ! $user->isAdmin() &&
            (! $user->isOrganizer() || $budget->event->organizer_id != $user->id)
        ) {
            abort(403, 'You are not authorized to delete this budget.');
        }

        DB::transaction(function () use ($budget): void {
            $locked = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            abort_unless($locked->status === 'draft', 409, 'Only draft budgets may be deleted.');
            $locked->delete();
        });

        return redirect()
            ->route('budgets.index')
            ->with('status', 'Budget deleted successfully.');
    }

    public function addItem(Request $request, Budget $budget)
    {
        $user = auth()->user();

        if (
            ! $user->isAdmin() &&
            (! $user->isOrganizer() || $budget->event->organizer_id != $user->id)
        ) {
            abort(403, 'You are not authorized to modify this budget.');
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);

        DB::transaction(function () use ($budget, $validated): void {
            $locked = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            abort_unless(in_array($locked->status, ['draft', 'revision_requested'], true), 409);
            $locked->items()->create($validated);
        });

        return redirect()
            ->route('budgets.show', $budget)
            ->with('status', 'Budget item added successfully.');
    }

    public function submit(Request $request, Budget $budget, BudgetService $service)
    {
        $service->submit($budget, $request->user());

        return back()->with('status', 'Budget submitted for review.');
    }

    public function review(Request $request, Budget $budget, BudgetService $service)
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,revision_requested,rejected'],
            'feedback' => ['nullable', 'string', 'max:2000']]);
        $service->review($budget, $request->user(), $data['decision'], $data['feedback'] ?? null);

        return back()->with('status', 'Budget review recorded.');
    }

    public function updateItem(Request $request, Budget $budget, BudgetItem $item)
    {
        $data = $request->validate(['description' => ['required', 'string', 'max:255'], 'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99']]);
        $this->changeItem($request, $budget, $item, $data);

        return back()->with('status', 'Budget item updated.');
    }

    public function removeItem(Request $request, Budget $budget, BudgetItem $item)
    {
        $this->changeItem($request, $budget, $item, null);

        return back()->with('status', 'Budget item removed.');
    }

    private function changeItem(Request $request, Budget $budget, BudgetItem $item, ?array $data): void
    {
        abort_unless($request->user()->isAdmin() || ($request->user()->isOrganizer() && (int) $budget->event->organizer_id === (int) $request->user()->id), 403);
        abort_unless((int) $item->budget_id === (int) $budget->id, 404);
        DB::transaction(function () use ($budget, $item, $data): void {
            $locked = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            abort_unless(in_array($locked->status, ['draft', 'revision_requested'], true), 409);
            $lockedItem = $locked->items()->lockForUpdate()->findOrFail($item->id);
            if ($data === null) {
                $lockedItem->delete();
            } else {
                $lockedItem->update($data);
            }
        });
    }
}
