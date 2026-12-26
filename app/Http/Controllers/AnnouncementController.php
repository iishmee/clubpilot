<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
            'audience' => ['required', 'in:all,organizers,members'],
        ]);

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
