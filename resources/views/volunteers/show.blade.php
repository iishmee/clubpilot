@extends('layouts.app')

@section('title', $opportunity->title.' · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('volunteers.index') }}"><x-icon name="arrow-left" size="14" />Back to all opportunities</a>
    <x-page-header :eyebrow="$opportunity->event?->title" :title="$opportunity->title">
        <x-slot:actions>
            <x-status.volunteer :status="$opportunity->status" size="lg" />
        </x-slot:actions>
    </x-page-header>

    {{-- Validation errors are shown by the layout's flash partial. --}}

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card card-body">
                <dl class="cp-detail-list">
                    <div><dt>Description</dt><dd>{!! nl2br(e($opportunity->description ?: 'No description provided.')) !!}</dd></div>
                    <div>
                        <dt>Slots filled</dt>
                        <dd>
                            {{ $acceptedCount }} / {{ $opportunity->slots_needed }}
                            @if ($opportunity->slots_needed > 0)
                                <div class="cp-progress cp-progress-inline" role="presentation"><span style="width: {{ min(100, round($acceptedCount / $opportunity->slots_needed * 100)) }}%"></span></div>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

<<<<<<< HEAD
            @if (auth()->user()->isAdmin() || auth()->user()->can('manage', $opportunity))
                <div class="mb-3">
                    <a class="btn btn-outline-primary" href="{{ route('shifts.index', $opportunity) }}">Shifts</a>
                    <a class="btn btn-outline-primary" href="{{ route('tasks.index', $opportunity) }}">Tasks</a>
                </div>
            @endif
            @can('manage', $opportunity)
                <section class="mt-4" aria-labelledby="applications-heading">
                    <h2 class="cp-section-title" id="applications-heading">Applications</h2>
                    @forelse ($applications as $application)
                        <article class="card card-body cp-list-card mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <strong>{{ $application->user?->name }}</strong>
                                <x-status.volunteer :status="$application->status" />
                            </div>
                            @if ($application->message)<p class="mb-0 mt-2 text-body-secondary">{{ $application->message }}</p>@endif
                            @if ($application->status === 'pending')
                                <form method="POST" action="{{ route('volunteers.applications.review', $application) }}" class="mt-3 d-flex flex-wrap gap-2">
                                    @csrf
                                    <button name="decision" value="accepted" class="btn btn-sm btn-success"><x-icon name="check" size="13" />Accept</button>
                                    <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger"><x-icon name="x" size="13" />Reject</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <x-empty-state icon="inbox" title="No applications yet" size="sm">
                            Members who apply to help will appear here for you to accept or decline.
                        </x-empty-state>
                    @endforelse
=======
    @if (auth()->user()->isAdmin())
        <div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('shifts.index', $opportunity) }}">View shifts</a> <a class="btn btn-outline-primary" href="{{ route('tasks.index', $opportunity) }}">View tasks</a></div>
    @endif

    @can('manage', $opportunity)
        <div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('shifts.index', $opportunity) }}">Manage shifts</a> <a class="btn btn-outline-primary" href="{{ route('tasks.index', $opportunity) }}">Manage tasks</a></div>

        @if ($opportunity->status === 'open')
            <form method="POST" action="{{ route('volunteers.close', $opportunity) }}" class="mb-4">
                @csrf
                <button class="btn btn-outline-secondary">Close recruitment</button>
            </form>
        @endif

        <h2 class="h4">Applications</h2>
        @forelse ($applications as $application)
            <article class="border rounded p-3 mb-2">
                <div class="d-flex justify-content-between align-items-center">
                    <strong>{{ $application->user?->name }}</strong>
                    <span class="badge text-bg-secondary">{{ str($application->status)->title() }}</span>
                </div>
                @if ($application->message)<p class="mb-2 mt-2">{{ $application->message }}</p>@endif
                @if ($application->status === 'pending')
                    <form method="POST" action="{{ route('volunteers.applications.review', $application) }}" class="mt-2">
                        @csrf
                        <button name="decision" value="accepted" class="btn btn-sm btn-success">Accept</button>
                        <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                    </form>
                @endif
            </article>
        @empty
            <p>No applications yet.</p>
        @endforelse
    @endcan

    @if (auth()->user()->role === 'member')
        @if ($myApplication)
            <div class="alert alert-info">
                Your application status: <strong>{{ str($myApplication->status)->title() }}</strong>
            </div>
        @else
            @can('apply', $opportunity)
                <section class="card card-body">
                    <h2 class="h5">Apply to volunteer</h2>
                    <form method="POST" action="{{ route('volunteers.apply', $opportunity) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="message">Why do you want to help? (optional)</label>
                            <textarea class="form-control" id="message" name="message" rows="3">{{ old('message') }}</textarea>
                        </div>
                        <button class="btn btn-primary">Apply</button>
                    </form>
>>>>>>> origin/feature/f15
                </section>
            @endcan
        </div>

        <aside class="col-lg-4">
            @can('manage', $opportunity)
                @if ($opportunity->status === 'open')
                    <section class="card card-body mb-4">
                        <h2 class="cp-card-title">Recruitment</h2>
                        <p class="cp-card-hint">Closing stops new applications. Existing applications are kept.</p>
                        <form method="POST" action="{{ route('volunteers.close', $opportunity) }}" class="d-grid" data-confirm="Close recruitment for “{{ $opportunity->title }}”? Members will no longer be able to apply.">
                            @csrf
                            <button class="btn btn-outline-secondary"><x-icon name="lock" />Close recruitment</button>
                        </form>
                    </section>
                @endif
            @endcan

            @if (auth()->user()->role === 'member')
                @if ($myApplication)
                    <div class="cp-alert cp-alert-info" role="status">
                        <span class="cp-alert-icon"><x-icon name="info" size="18" /></span>
                        <div>
                            Your application status: <strong>{{ str($myApplication->status)->title() }}</strong>
                            <div class="mt-2"><x-status.volunteer :status="$myApplication->status" /></div>
                        </div>
                    </div>
                @else
                    @can('apply', $opportunity)
                        <section class="card card-body" aria-labelledby="apply-heading">
                            <h2 class="cp-card-title" id="apply-heading">Apply to volunteer</h2>
                            <p class="cp-card-hint">The organizer will review your application.</p>
                            <form method="POST" action="{{ route('volunteers.apply', $opportunity) }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label" for="message">Why do you want to help? <span class="cp-optional">(optional)</span></label>
                                    <textarea @class(['form-control', 'is-invalid' => $errors->has('message')]) id="message" name="message" rows="4" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                                    <x-field-error name="message" />
                                </div>
                                <div class="d-grid">
                                    <button class="btn btn-primary"><x-icon name="heart" />Apply</button>
                                </div>
                            </form>
                        </section>
                    @else
                        <x-empty-state icon="lock" title="Recruitment closed" size="sm">
                            This opportunity is closed.
                        </x-empty-state>
                    @endcan
                @endif
            @endif
        </aside>
    </div>
@endsection
