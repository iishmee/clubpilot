<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Models\VolunteerTask;
use App\Services\VolunteerTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VolunteerTaskController extends Controller
{
    public function __construct(private VolunteerTaskService $service) {}

    public function index(VolunteerOpportunity $opportunity): View
    {
        Gate::authorize('viewAny', [VolunteerTask::class, $opportunity]);
        $opportunity->load('event');

        $tasks = VolunteerTask::query()
            ->where('volunteer_opportunity_id', $opportunity->id)
            ->with('assignee')
            ->latest()
            ->get();

        $volunteers = User::query()
            ->whereIn('id', VolunteerApplication::query()
                ->where('volunteer_opportunity_id', $opportunity->id)
                ->where('status', VolunteerApplication::STATUS_ACCEPTED)
                ->select('user_id'))
            ->orderBy('name')
            ->get();

        return view('tasks.index', [
            'opportunity' => $opportunity,
            'tasks' => $tasks,
            'volunteers' => $volunteers,
            'canManage' => Gate::allows('create', [VolunteerTask::class, $opportunity]),
        ]);
    }

    public function store(Request $request, VolunteerOpportunity $opportunity): RedirectResponse
    {
        Gate::authorize('create', [VolunteerTask::class, $opportunity]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_at' => ['nullable', 'date'],
        ]);

        $this->service->create($opportunity, $data);

        return redirect()->route('tasks.index', $opportunity)->with('status', 'Task created.');
    }

    public function assign(Request $request, VolunteerTask $task): RedirectResponse
    {
        Gate::authorize('manage', $task);

        $data = $request->validate(['assigned_to' => ['nullable', 'integer', 'exists:users,id']]);
        $this->service->assign($task, isset($data['assigned_to']) ? (int) $data['assigned_to'] : null);

        return redirect()->route('tasks.index', $task->volunteer_opportunity_id)->with('status', 'Task assignment updated.');
    }

    public function updateStatus(Request $request, VolunteerTask $task): RedirectResponse
    {
        Gate::authorize('updateStatus', $task);

        $data = $request->validate(['status' => ['required', Rule::in(VolunteerTask::STATUSES)]]);
        $this->service->updateStatus($task, $data['status']);

        return back()->with('status', 'Task status updated.');
    }

    public function destroy(VolunteerTask $task): RedirectResponse
    {
        Gate::authorize('manage', $task);

        $this->service->delete($task);

        return redirect()->route('tasks.index', $task->volunteer_opportunity_id)->with('status', 'Task deleted.');
    }

    /** A volunteer's own tasks. */
    public function mine(): View
    {
        abort_unless(auth()->user()->isMember(), 403);

        $tasks = VolunteerTask::query()
            ->where('assigned_to', auth()->id())
            ->with('opportunity.event')
            ->latest()
            ->get();

        return view('tasks.mine', compact('tasks'));
    }

    public function submitEvidence(Request $request, VolunteerTask $task): RedirectResponse
    {
        abort_unless((int) $task->assigned_to === (int) $request->user()->id, 403);
        $data = $request->validate(['evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,txt', 'max:5120']]);
        $path = $data['evidence']->store('task-evidence', 'local');
        try {
            DB::transaction(function () use ($task, $path): void {
                $locked = VolunteerTask::query()->lockForUpdate()->findOrFail($task->id);
                abort_unless((int) $locked->assigned_to === (int) auth()->id(), 403);
                abort_if(in_array($locked->status, ['submitted', 'verified'], true), 409);
                $locked->update(['status' => 'submitted', 'evidence_path' => $path, 'submitted_at' => now(), 'verification_feedback' => null]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('status', 'Evidence submitted for supervisor verification.');
    }

    public function verifyEvidence(Request $request, VolunteerTask $task): RedirectResponse
    {
        Gate::authorize('manage', $task);
        $data = $request->validate(['decision' => ['required', 'in:verified,returned'], 'feedback' => ['nullable', 'required_if:decision,returned', 'string', 'max:2000']]);
        DB::transaction(function () use ($task, $data, $request): void {
            $locked = VolunteerTask::query()->lockForUpdate()->findOrFail($task->id);
            abort_unless($locked->status === 'submitted', 409);
            $verified = $data['decision'] === 'verified';
            $locked->update(['status' => $verified ? 'verified' : 'in_progress', 'verified_by' => $verified ? $request->user()->id : null,
                'verified_at' => $verified ? now() : null, 'verification_feedback' => $data['feedback'] ?? null]);
        });

        return back()->with('status', 'Evidence review recorded.');
    }

    public function evidence(VolunteerTask $task)
    {
        Gate::authorize('updateStatus', $task);
        abort_unless($task->evidence_path && Storage::disk('local')->exists($task->evidence_path), 404);

        return Storage::disk('local')->download($task->evidence_path);
    }
}
