<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\User;
use App\Services\ClubPositionService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClubPositionController extends Controller
{
    public function __construct(
        private ClubPositionService $clubPositionService
    ) {
    }


    public function index(Request $request): View
    {
        $this->authorizeUniversityAdmin($request);

        $clubs = Club::orderBy('name')->get();

        $selectedClub = null;
        $assignments = collect();
        $unassignedMembers = collect();
        $positionSummary = [];

        if ($clubs->isNotEmpty()) {

            $clubId = $request->query('club_id');

            $selectedClub = $clubId
                ? $clubs->firstWhere('id', (int) $clubId)
                : $clubs->first();

            abort_unless($selectedClub, 404, 'Club not found.');

            $assignments = ClubPositionAssignment::with([
                'user',
                'assignedBy',
            ])
                ->where('club_id', $selectedClub->id)
                ->orderByRaw("
                    FIELD(position,
                    'President',
                    'Director',
                    'Vice President',
                    'Assistant Director',
                    'Advisor',
                    'Senior Executive',
                    'Junior Executive',
                    'General Member')
                ")
                ->get();

            $unassignedMembers = $this->clubPositionService
                ->getUnassignedMembers($selectedClub);

            $positionSummary = $this->clubPositionService
                ->getPositionSummary($selectedClub);
        }

        return view('club-positions.index', compact(
            'clubs',
            'selectedClub',
            'assignments',
            'unassignedMembers',
            'positionSummary'
        ));
    }


    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUniversityAdmin($request);

        $validated = $request->validate([
            'club_id' => [
                'required',
                'integer',
                'exists:clubs,id',
            ],

            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'position' => [
                'required',
                'string',
                'in:President,Director,Vice President,Assistant Director,Advisor,Senior Executive,Junior Executive,General Member',
            ],
        ]);

        $club = Club::findOrFail($validated['club_id']);

        $member = User::findOrFail($validated['user_id']);

        $this->clubPositionService->assignInitialPosition(
            $club,
            $member,
            $request->user(),
            $validated['position']
        );

        return redirect()
            ->route('club-positions.index', [
                'club_id' => $club->id,
            ])
            ->with(
                'success',
                'Club position assigned successfully.'
            );
    }


    private function authorizeUniversityAdmin(Request $request): void
    {
        abort_unless(
            $request->user()
                && $request->user()->isUniversityAdmin(),
            403,
            'Only university administrators can manage club positions.'
        );
    }
}
