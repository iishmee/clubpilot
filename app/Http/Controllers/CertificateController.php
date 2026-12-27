<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Event;
use App\Models\User;
use App\Models\VolunteerOpportunity;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function __construct(private CertificateService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Certificate::class);
        $user = auth()->user();

        $query = Certificate::query()
            ->with(['user', 'issuer', 'opportunity.event', 'event'])
            ->latest('issued_at')
            ->latest('id');

        // Admin: everything. Organizer: certificates for their own events. Member: only their own.
        if ($user->isOrganizer()) {
            $query->where(fn ($q) => $q->whereHas('opportunity.event', fn ($e) => $e->where('organizer_id', $user->id))->orWhereHas('event', fn ($e) => $e->where('organizer_id', $user->id)));
        } elseif (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        return view('certificates.index', [
            'certificates' => $query->paginate(15),
            'eligible' => $user->isOrganizer() ? $this->service->eligibleFor($user) : collect(),
            'isMember' => ! $user->isAdmin() && ! $user->isOrganizer(),
        ]);
    }

    public function store(Request $request, VolunteerOpportunity $opportunity): RedirectResponse
    {
        Gate::authorize('issue', [Certificate::class, $opportunity]);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $volunteer = User::query()->findOrFail($data['user_id']);
        $this->service->issue($opportunity, $volunteer, $request->user());

        return redirect()->route('certificates.index')->with('status', 'Certificate issued to '.$volunteer->name.'.');
    }

    public function download(Certificate $certificate): Response
    {
        Gate::authorize('view', $certificate);

        return response($this->service->renderPdf($certificate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="certificate-'.$certificate->certificate_number.'.pdf"',
        ]);
    }

    public function participant(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $this->service->issueParticipant($event, User::query()->findOrFail($data['user_id']), $request->user());

        return redirect()->route('certificates.index')->with('status', 'Participant certificate issued.');
    }

    public function verify(string $certificate_number): JsonResponse
    {
        $certificate = Certificate::query()->where('certificate_number', $certificate_number)->firstOrFail();

        return response()->json(['valid' => true, 'certificate_number' => $certificate->certificate_number,
            'category' => $certificate->category, 'event' => $certificate->event?->title ?? $certificate->opportunity?->event?->title,
            'issued_at' => $certificate->issued_at?->toDateString()])->header('Cache-Control', 'private, no-store');
    }
}
