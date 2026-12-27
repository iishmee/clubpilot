<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\DuesCharge;
use App\Models\MemberDues;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Policies\DuesPolicy;
use App\Services\DuesService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DuesController extends Controller
{
    public function __construct(
        private DuesService $duesService,
        private DuesPolicy $duesPolicy
    ) {
    }

    private function authenticatedUser(
        Request $request
    ): User {

        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    public function index(Request $request)
    {
        $user = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->viewAny($user),
            403
        );

        if ($this->duesPolicy->createCharge($user)) {

            $validated = $request->validate([
                'club_id' => [
                    'nullable',
                    'integer',
                    'exists:clubs,id',
                ],
            ]);

            $selectedClubId = $validated['club_id'] ?? null;

            $clubs = Club::query()->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->managedClubIds(['treasurer', 'president'])))
                ->orderBy('name')
                ->get();

            $chargeQuery = DuesCharge::query()
                ->with(['club', 'createdBy'])
                ->withCount([
                    'memberDues',

                    'memberDues as paid_count' => function ($query) {

                        $query->where(
                            'status',
                            MemberDues::STATUS_PAID
                        );
                    },

                    'memberDues as pending_count' => function ($query) {

                        $query->where(
                            'status',
                            MemberDues::STATUS_PENDING
                        );
                    },
                ]);

            $duesQuery = MemberDues::query();

            $paymentQuery = PaymentRecord::query()
                ->with([
                    'memberDues.charge.club',
                    'memberDues.membership.user',
                    'submittedBy',
                ])
                ->where(
                    'status',
                    PaymentRecord::STATUS_PENDING
                );

            if (! $user->isAdmin()) {
                $ids = $user->managedClubIds(['treasurer', 'president']);
                $chargeQuery->whereIn('club_id', $ids);
                $duesQuery->whereHas('charge', fn ($q) => $q->whereIn('club_id', $ids));
                $paymentQuery->whereHas('memberDues.charge', fn ($q) => $q->whereIn('club_id', $ids));
            }
            if ($selectedClubId) {

                $chargeQuery->where(
                    'club_id',
                    $selectedClubId
                );

                $duesQuery->whereHas(
                    'charge',
                    function ($query) use ($selectedClubId) {

                        $query->where(
                            'club_id',
                            $selectedClubId
                        );
                    }
                );

                $paymentQuery->whereHas(
                    'memberDues.charge',
                    function ($query) use ($selectedClubId) {

                        $query->where(
                            'club_id',
                            $selectedClubId
                        );
                    }
                );
            }

            $summary = $this->duesService->getSummary(
                $duesQuery
            );

            $charges = $chargeQuery
                ->latest()
                ->paginate(10, ['*'], 'charges_page')
                ->withQueryString();

            $pendingPayments = $paymentQuery
                ->latest('submitted_at')
                ->paginate(10, ['*'], 'payments_page')
                ->withQueryString();

            return view('dues.index', compact(
                'user',
                'clubs',
                'selectedClubId',
                'summary',
                'charges',
                'pendingPayments'
            ));
        }

        $duesQuery = MemberDues::query()
            ->whereHas('membership', function ($query) use ($user) {

                $query->where('user_id', $user->id);

            });

        $summary = $this->duesService->getSummary(
            $duesQuery
        );

        $memberDues = $duesQuery
            ->with([
                'charge.club',
                'membership',
                'payments',
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dues.student-index', compact(
            'user',
            'summary',
            'memberDues'
        ));
    }

    public function create(Request $request)
    {
        $user = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->createCharge($user),
            403
        );

        $clubs = Club::query()->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->managedClubIds(['treasurer', 'president'])))
            ->withCount([
                'memberships as active_members_count' => function ($query) {

                    $query->where(
                        'status',
                        Membership::STATUS_ACTIVE
                    );
                },
            ])
            ->orderBy('name')
            ->get();

        $feeTypes = DuesCharge::TYPES;

        return view('dues.create', compact(
            'clubs',
            'feeTypes'
        ));
    }

    public function store(Request $request)
    {
        $admin = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->createCharge($admin),
            403
        );

        $validated = $request->validate([
            'club_id' => [
                'required',
                'integer',
                'exists:clubs,id',
            ],

            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'type' => [
                'required',
                Rule::in(array_keys(DuesCharge::TYPES)),
            ],

            'amount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],

            'due_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
        ]);

        $charge = $this->duesService->createCharge(
            $admin,
            $validated
        );

        return redirect()
            ->route('dues.show', $charge)
            ->with(
                'success',
                'Fee created and assigned to all active club members.'
            );
    }

    public function show(
        Request $request,
        DuesCharge $charge
    ) {

        $user = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->viewCharge($user, $charge),
            403
        );

        $charge->load([
            'club',
            'createdBy',
        ]);

        $summary = $this->duesService->getSummary(
            MemberDues::query()
                ->where('dues_charge_id', $charge->id)
        );

        $members = $charge->memberDues()
            ->with([
                'membership.user',
                'payments',
            ])
            ->orderBy('id')
            ->paginate(15);

        return view('dues.show', compact(
            'user',
            'charge',
            'summary',
            'members'
        ));
    }

    public function member(
        Request $request,
        MemberDues $memberDues
    ) {

        $user = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->viewMemberDues(
                $user,
                $memberDues
            ),
            403
        );

        $memberDues->load([
            'charge.club',
            'membership.user',
        ]);

        $payments = $memberDues->payments()
            ->with([
                'submittedBy',
                'reviewedBy',
            ])
            ->latest('submitted_at')
            ->get();

        $paymentMethods = PaymentRecord::METHODS;

        $canPay = $this->duesPolicy->submitPayment(
            $user,
            $memberDues
        );

        return view('dues.member', compact(
            'user',
            'memberDues',
            'payments',
            'paymentMethods',
            'canPay'
        ));
    }

    public function submitPayment(
        Request $request,
        MemberDues $memberDues
    ) {

        $student = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->submitPayment(
                $student,
                $memberDues
            ),
            403
        );

        $validated = $request->validate([
            'method' => [
                'required',
                Rule::in(array_keys(PaymentRecord::METHODS)),
            ],

            'transaction_reference' => [
                'required_unless:method,cash',
                'nullable',
                'string',
                'max:100',
            ],

            'payment_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'payment_note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $this->duesService->submitPayment(
            $memberDues,
            $student,
            $validated
        );

        return redirect()
            ->route('dues.member', $memberDues)
            ->with(
                'success',
                'Payment submitted successfully. Please wait for administrator verification.'
            );
    }

    public function approvePayment(
        Request $request,
        PaymentRecord $payment
    ) {

        $admin = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->reviewPayment(
                $admin,
                $payment
            ),
            403
        );

        $validated = $request->validate([
            'review_note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $this->duesService->approvePayment(
            $payment,
            $admin,
            $validated['review_note'] ?? null
        );

        return redirect()
            ->route('dues.member', $payment->member_dues_id)
            ->with(
                'success',
                'Payment approved and the assigned fee has been marked as paid.'
            );
    }

    public function rejectPayment(
        Request $request,
        PaymentRecord $payment
    ) {

        $admin = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->reviewPayment(
                $admin,
                $payment
            ),
            403
        );

        $validated = $request->validate([
            'review_note' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $this->duesService->rejectPayment(
            $payment,
            $admin,
            $validated['review_note']
        );

        return redirect()
            ->route('dues.member', $payment->member_dues_id)
            ->with(
                'success',
                'Payment rejected. The assigned fee remains unpaid.'
            );
    }

    public function receipt(
        Request $request,
        PaymentRecord $payment
    ) {

        $user = $this->authenticatedUser($request);

        abort_unless(
            $this->duesPolicy->viewReceipt(
                $user,
                $payment
            ),
            403
        );

        $payment->load([
            'memberDues.charge.club',
            'memberDues.membership.user',
            'submittedBy',
            'reviewedBy',
        ]);

        return view('dues.receipt', compact(
            'user',
            'payment'
        ));
    }
}
