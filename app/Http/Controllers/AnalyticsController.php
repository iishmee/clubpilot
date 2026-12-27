<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function __construct(private AnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isOrganizer() || $user->managedClubIds() !== [], 403);

        return view('analytics.index', ['analytics' => $this->analytics->overview($user, $this->filters($request))]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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

    private function filters(Request $request): array
    {
        return $request->validate(['club_id' => ['nullable', 'integer', 'exists:clubs,id'], 'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isOrganizer() || $user->managedClubIds() !== [], 403);
        $data = $this->analytics->overview($user, $this->filters($request));

        return response()->streamDownload(function () use ($data): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['metric', 'value'], ',', '"', '');
            foreach (array_merge($data['totals'], $data['extended']) as $metric => $value) {
                fputcsv($stream, [$metric, $value], ',', '"', '');
            }
            fclose($stream);
        }, 'clubpilot-analytics.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
