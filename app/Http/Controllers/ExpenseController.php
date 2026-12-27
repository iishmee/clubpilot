<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenses) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ExpenseClaim::class);

        $user = $request->user();
        $status = in_array($request->query('status'), ExpenseClaim::STATUSES, true)
            ? $request->query('status')
            : null;

        $claims = ExpenseClaim::query()
            ->with(['event', 'claimant'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where(fn ($q) => $q->where('user_id', $user->id)->orWhereHas('event', fn ($e) => $e->whereIn('club_id', $user->managedClubIds(['expense_reviewer'])))))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', compact('claims', 'status'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ExpenseClaim::class);

        $events = Event::query()
            ->where(fn ($q) => $q->where('organizer_id', $request->user()->id)->orWhereIn('club_id', $request->user()->managedClubIds(['representative', 'treasurer'])))
            ->where('proposal_status', Event::STATUS_APPROVED)
            ->orderBy('title')
            ->get(['id', 'title', 'club_name']);

        return view('expenses.create', compact('events'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ExpenseClaim::class);

        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'receipt_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $event = Event::query()->findOrFail($data['event_id']);
        $claim = $this->expenses->submit($event, $request->user(), $data);

        return redirect()->route('expenses.show', $claim)
            ->with('status', 'Expense claim submitted for review.');
    }

    public function show(ExpenseClaim $expense): View
    {
        Gate::authorize('view', $expense);

        $expense->load(['event', 'claimant', 'reviewer', 'reimbursement.payer']);

        $budget = $expense->event?->budget;
        $comparison = ['approved_budget' => $budget?->status === 'approved' ? $budget->total_amount : null,
            'claimed' => ExpenseClaim::query()->where('event_id', $expense->event_id)->sum('amount'),
            'approved' => ExpenseClaim::query()->where('event_id', $expense->event_id)->whereIn('status', ['approved', 'reimbursed'])->sum('amount'),
            'reimbursed' => ExpenseClaim::query()->where('event_id', $expense->event_id)->where('status', 'reimbursed')->sum('amount')];

        return view('expenses.show', ['claim' => $expense, 'comparison' => $comparison]);
    }

    public function review(Request $request, ExpenseClaim $expense): RedirectResponse
    {
        Gate::authorize('review', $expense);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_comment' => ['nullable', 'string', 'required_if:decision,rejected', 'max:2000'],
        ]);

        $this->expenses->review($expense, $request->user(), $data['decision'], $data['review_comment'] ?? null);

        return redirect()->route('expenses.show', $expense)->with('status', 'Review recorded.');
    }

    public function reimburse(Request $request, ExpenseClaim $expense): RedirectResponse
    {
        Gate::authorize('reimburse', $expense);

        $data = $request->validate([
            'method' => ['required', 'in:cash,bank_transfer,other'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $this->expenses->reimburse($expense, $request->user(), $data);

        return redirect()->route('expenses.show', $expense)->with('status', 'Claim marked as reimbursed.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function receipt(ExpenseClaim $expense)
    {
        Gate::authorize('view', $expense);
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->download($expense->receipt_path);
    }
}
