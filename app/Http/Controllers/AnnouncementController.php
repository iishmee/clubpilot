<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        $announcements = Announcement::query()
            ->visibleTo(auth()->user())
            ->with('author')
            ->latest()
            ->paginate(15);

        return view('announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        Gate::authorize('create', Announcement::class);

        return view('announcements.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Announcement::class);

        $data = $request->validate([
            'club_name' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', 'in:all,organizers,members,officers,volunteers'],
            'club_id' => ['nullable', 'integer', 'exists:clubs,id'],
            'event_id' => ['nullable', 'required_if:audience,volunteers', 'integer', 'exists:events,id'],
            'publish_at' => ['nullable', 'date', 'after:now'],
        ]);

        if (! $request->user()->isAdmin() && ! $request->user()->isOrganizer() && empty($data['club_id'])) {
            throw ValidationException::withMessages(['club_id' => 'Choose the club you represent.']);
        }
        if (! empty($data['club_id'])) {
            abort_unless($request->user()->canManageClub((int) $data['club_id']), 403);
        }
        if (! empty($data['event_id'])) {
            $event = Event::query()->findOrFail($data['event_id']);
            abort_unless($request->user()->isAdmin() || (int) $event->organizer_id === (int) $request->user()->id, 403);
            if ($event->club_id !== null) {
                $data['club_id'] = $event->club_id;
            }
        }
        if ($data['audience'] === 'officers' && empty($data['club_id'])) {
            throw ValidationException::withMessages(['club_id' => 'Select a club for officer announcements.']);
        }
        $announcement = DB::transaction(function () use ($data, $request) {
            $announcement = Announcement::query()->create([
                ...$data,
                'author_id' => $request->user()->id,
            ]);
            $this->notifications->notifyAnnouncement($announcement);

            return $announcement;
        });

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Announcement posted and recipients notified.');
    }

    public function show(Announcement $announcement): View
    {
        Gate::authorize('view', $announcement);

        Notification::query()
            ->where('user_id', auth()->id())
            ->where('announcement_id', $announcement->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $announcement->load('author');

        return view('announcements.show', compact('announcement'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $announcement->delete();

        return redirect()->route('announcements.index')->with('status', 'Announcement deleted.');
    }

    public function notifications(): View
    {
        $notifications = Notification::query()
            ->where('user_id', auth()->id())
            ->whereHas('announcement', fn ($q) => $q->visibleTo(auth()->user()))
            ->latest()
            ->paginate(20);

        return view('announcements.notifications', compact('notifications'));
    }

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
}
