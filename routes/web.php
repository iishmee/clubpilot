<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\ClubProposalController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ClubPositionController;
use App\Http\Controllers\ElectionController;
use App\Http\Controllers\ElectionRunoffController;
use App\Http\Controllers\DuesController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view(Auth::check() ? 'dashboard' : 'auth.login');
})->name('home');

Route::middleware('guest')->group(function () {

    Route::get('/login', [SessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [SessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

});

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::view('/dashboard', 'dashboard')
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {

    Route::get('/club-proposals', [ClubProposalController::class, 'index'])
        ->name('club-proposals.index');

    Route::get('/club-proposals/create', [ClubProposalController::class, 'create'])
        ->name('club-proposals.create');

    Route::post('/club-proposals', [ClubProposalController::class, 'store'])
        ->name('club-proposals.store');

    Route::get('/club-proposals/{clubProposal}', [ClubProposalController::class, 'show'])
        ->name('club-proposals.show');

    Route::post('/club-proposals/{clubProposal}/approve', [ClubProposalController::class, 'approve'])
        ->name('club-proposals.approve');

    Route::post('/club-proposals/{clubProposal}/reject', [ClubProposalController::class, 'reject'])
        ->name('club-proposals.reject');

    Route::get('/club-proposals/{clubProposal}/constitution', [ClubProposalController::class, 'downloadConstitution'])
        ->name('club-proposals.constitution');

    Route::get('/clubs', [ClubProposalController::class, 'directory'])
        ->name('clubs.directory');

    Route::get('/memberships', [MembershipController::class, 'index'])
        ->name('memberships.index');

    Route::get('/memberships/create', [MembershipController::class, 'create'])
        ->name('memberships.create');

    Route::post('/memberships', [MembershipController::class, 'store'])
        ->name('memberships.store');

    Route::get('/memberships/{membership}', [MembershipController::class, 'show'])
        ->name('memberships.show');

    Route::post('/clubs/{club}/memberships/invite', [MembershipController::class, 'invite'])
        ->name('memberships.invite');

    Route::post('/memberships/{membership}/accept', [MembershipController::class, 'acceptInvitation'])
        ->name('memberships.accept');

    Route::post('/memberships/{membership}/approve', [MembershipController::class, 'approve'])
        ->name('memberships.approve');

    Route::post('/memberships/{membership}/reject', [MembershipController::class, 'reject'])
        ->name('memberships.reject');

    Route::post('/memberships/{membership}/deactivate', [MembershipController::class, 'deactivate'])
        ->name('memberships.deactivate');

    Route::post('/memberships/{membership}/graduate', [MembershipController::class, 'graduate'])
        ->name('memberships.graduate');

    Route::post('/memberships/{membership}/reactivate', [MembershipController::class, 'reactivate'])
        ->name('memberships.reactivate');

    Route::get('/loans', [LoanController::class, 'index'])
        ->name('loans.index');

    Route::get('/loans/create', [LoanController::class, 'create'])
        ->name('loans.create');

    Route::post('/loans', [LoanController::class, 'store'])
        ->name('loans.store');

    Route::get('/loans/{loan}', [LoanController::class, 'show'])
        ->name('loans.show');

    Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])
        ->name('loans.approve');

    Route::post('/loans/{loan}/reject', [LoanController::class, 'reject'])
        ->name('loans.reject');

    Route::post('/loans/{loan}/issue', [LoanController::class, 'issue'])
        ->name('loans.issue');

    Route::post('/loans/{loan}/return', [LoanController::class, 'returnEquipment'])
        ->name('loans.return');

    Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])
        ->name('loans.cancel');

    Route::get('/equipment', [EquipmentController::class, 'index'])
        ->name('equipment.index');

    Route::get('/equipment/create', [EquipmentController::class, 'create'])
        ->name('equipment.create');

    Route::post('/equipment', [EquipmentController::class, 'store'])
        ->name('equipment.store');

    Route::get('/equipment/{equipment}', [EquipmentController::class, 'show'])
        ->name('equipment.show');

    Route::get('/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])
        ->name('equipment.edit');

    Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])
        ->name('equipment.update');

    Route::post('/equipment/{equipment}/deactivate', [EquipmentController::class, 'deactivate'])
        ->name('equipment.deactivate');

    Route::post('/equipment/{equipment}/activate', [EquipmentController::class, 'activate'])
        ->name('equipment.activate');

    Route::get('/club-positions', [ClubPositionController::class, 'index'])
        ->name('club-positions.index');

    Route::post('/club-positions', [ClubPositionController::class, 'store'])
        ->name('club-positions.store');

    Route::get('/elections', [ElectionController::class, 'index'])
        ->name('elections.index');

    Route::get('/elections/create', [ElectionController::class, 'create'])
        ->name('elections.create');

    Route::post('/elections', [ElectionController::class, 'store'])
        ->name('elections.store');

    Route::get('/elections/{election}', [ElectionController::class, 'show'])
        ->name('elections.show');

    Route::post('/elections/{election}/activate', [ElectionController::class, 'activate'])
        ->name('elections.activate');

    Route::post('/elections/{election}/register-candidate', [ElectionController::class, 'registerCandidate'])
        ->name('elections.register-candidate');

    Route::get('/elections/{election}/vote', [ElectionController::class, 'vote'])
        ->name('elections.vote');

    Route::post('/elections/{election}/vote', [ElectionController::class, 'castVote'])
        ->name('elections.cast-vote');

    Route::get('/elections/{election}/results', [ElectionController::class, 'results'])
        ->name('elections.results');

    Route::post('/elections/{election}/publish-results', [ElectionController::class, 'publishResults'])
        ->name('elections.publish-results');

    Route::post('/elections/{election}/cancel', [ElectionController::class, 'cancel'])
        ->name('elections.cancel');

    Route::get('/elections/{election}/runoffs', [ElectionRunoffController::class, 'index'])
        ->name('elections.runoffs.index');

    Route::post('/election-positions/{position}/runoffs', [ElectionRunoffController::class, 'store'])
        ->name('elections.runoffs.store');

    Route::get('/election-runoffs/{runoff}', [ElectionRunoffController::class, 'show'])
        ->name('elections.runoffs.show');

    Route::post('/election-runoffs/{runoff}/vote', [ElectionRunoffController::class, 'castVote'])
        ->name('elections.runoffs.vote');

    Route::get('/dues', [DuesController::class, 'index'])
        ->name('dues.index');

    Route::get('/dues/create', [DuesController::class, 'create'])
        ->name('dues.create');

    Route::post('/dues', [DuesController::class, 'store'])
        ->name('dues.store');

    Route::get('/dues/charges/{charge}', [DuesController::class, 'show'])
        ->name('dues.show');

    Route::get('/dues/members/{memberDues}', [DuesController::class, 'member'])
        ->name('dues.member');

    Route::post('/dues/members/{memberDues}/payments', [DuesController::class, 'submitPayment'])
        ->name('dues.payments.store');

    Route::post('/dues/payments/{payment}/approve', [DuesController::class, 'approvePayment'])
        ->name('dues.payments.approve');

    Route::post('/dues/payments/{payment}/reject', [DuesController::class, 'rejectPayment'])
        ->name('dues.payments.reject');

    Route::get('/dues/payments/{payment}/receipt', [DuesController::class, 'receipt'])
        ->name('dues.receipt');

});

Route::get('/welcome', function () {
    return response(File::get(public_path('frontend/index.html')), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->name('welcome');
