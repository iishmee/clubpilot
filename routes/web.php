<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VolunteerRecruitmentController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view(auth()->check() ? 'dashboard' : 'auth.login');
})->name('home');

require __DIR__.'/analytics.php';

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

require __DIR__.'/expenses.php';

Route::view('/dashboard', 'dashboard')
    ->middleware('auth')
    ->name('dashboard');
    
require __DIR__.'/finance-communication.php'; 

Route::middleware('auth')->group(function () {
    Route::resource('events', EventController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::post('/events/{event}/submit', [EventController::class, 'submit'])->name('events.submit');
    Route::get('/event-reviews', [EventController::class, 'reviewIndex'])->name('events.reviews.index');
    Route::post('/events/{event}/review', [EventController::class, 'review'])->name('events.review');

    Route::get('/events/{event}/reservations/create', [ReservationController::class, 'create'])->name('events.reservations.create');
    Route::post('/events/{event}/reservations', [ReservationController::class, 'store'])->name('events.reservations.store');
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/venue-request-reviews', [ReservationController::class, 'reviewIndex'])->name('reservations.reviews.index');
    Route::post('/reservations/{reservation}/review', [ReservationController::class, 'review'])->name('reservations.review');

    Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
    Route::get('/venues/create', [VenueController::class, 'create'])->name('venues.create');
    Route::post('/venues', [VenueController::class, 'store'])->name('venues.store');

    Route::get('/volunteer-opportunities', [VolunteerRecruitmentController::class, 'index'])->name('volunteers.index');
    Route::get('/events/{event}/volunteer-opportunities/create', [VolunteerRecruitmentController::class, 'create'])->name('volunteers.create');
    Route::post('/events/{event}/volunteer-opportunities', [VolunteerRecruitmentController::class, 'store'])->name('volunteers.store');
    Route::get('/volunteer-opportunities/{opportunity}', [VolunteerRecruitmentController::class, 'show'])->name('volunteers.show');
    Route::post('/volunteer-opportunities/{opportunity}/apply', [VolunteerRecruitmentController::class, 'apply'])->name('volunteers.apply');
    Route::post('/volunteer-opportunities/{opportunity}/close', [VolunteerRecruitmentController::class, 'close'])->name('volunteers.close');
    Route::post('/volunteer-applications/{application}/review', [VolunteerRecruitmentController::class, 'reviewApplication'])->name('volunteers.applications.review');
<<<<<<< HEAD

    // F08 — Event session and agenda scheduling.
    Route::get('/events/{event}/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/events/{event}/agenda/create', [AgendaController::class, 'create'])->name('agenda.create');
    Route::post('/events/{event}/agenda', [AgendaController::class, 'store'])->name('agenda.store');
    Route::get('/agenda-sessions/{agendaSession}/edit', [AgendaController::class, 'edit'])->name('agenda.edit');
    Route::put('/agenda-sessions/{agendaSession}', [AgendaController::class, 'update'])->name('agenda.update');
    Route::delete('/agenda-sessions/{agendaSession}', [AgendaController::class, 'destroy'])->name('agenda.destroy');

    // F09 — Event registration and automatic waitlisting.
    Route::get('/open-events', [RegistrationController::class, 'browse'])->name('registrations.browse');
    Route::get('/my-registrations', [RegistrationController::class, 'index'])->name('registrations.index');
    Route::post('/events/{event}/register', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
    Route::get('/events/{event}/roster', [RegistrationController::class, 'roster'])->name('registrations.roster');
    Route::post('/events/{event}/capacity', [RegistrationController::class, 'capacity'])->name('registrations.capacity');

    // F10 — Event check-in and attendance verification.
    Route::get('/events/{event}/check-in', [AttendanceController::class, 'desk'])->name('attendance.desk');
    Route::post('/events/{event}/check-in', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('/registrations/{registration}/check-in', [AttendanceController::class, 'manual'])->name('attendance.manual');
    Route::delete('/attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
=======
    require __DIR__.'/volunteers.php';
>>>>>>> origin/feature/f15
});

Route::get('/welcome', function () {
    return response(File::get(public_path('frontend/index.html')), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->name('welcome');

require __DIR__.'/service_hours.php';

require __DIR__.'/certificates.php';
