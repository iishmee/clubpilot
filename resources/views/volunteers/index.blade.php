@extends('layouts.app')

@section('title', 'Volunteering · ClubPilot')

@section('content')
    <x-page-header eyebrow="Get involved" title="Volunteer opportunities">
        Help run club events, or recruit helpers for your own.
    </x-page-header>

    @if (auth()->user()->role === 'member')
        <p><a class="btn btn-outline-primary" href="{{ route('shifts.mine') }}">My shifts</a> <a class="btn btn-outline-primary" href="{{ route('tasks.mine') }}">My tasks</a></p>
    @endif

    @if (auth()->user()->isOrganizer())
        <section class="card card-body mb-4" aria-labelledby="recruit-heading">
            <h2 class="cp-card-title" id="recruit-heading">Recruit volunteers for an approved event</h2>
            <p class="cp-card-hint">Create an opportunity and members can apply to help.</p>
            @forelse ($events as $event)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-top">
                    <span class="fw-semibold">{{ $event->title }}</span>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('volunteers.create', $event) }}"><x-icon name="plus" size="13" />Add opportunity</a>
                </div>
            @empty
                <p class="mb-0 text-body-secondary">You have no approved events yet. An event must be approved before you can recruit volunteers.</p>
            @endforelse
        </section>
    @endif

    @if ($opportunities->isEmpty())
        <x-empty-state icon="heart" title="No volunteer opportunities yet">
            When organizers need helpers for their events, the roles will be listed here for you to apply.
        </x-empty-state>
    @else
        <div class="card cp-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle cp-table cp-table-stack">
                    <thead><tr><th>Opportunity</th><th>Event</th><th>Slots filled</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($opportunities as $opportunity)
                            <tr>
                                <td class="cp-cell-primary"><a class="cp-row-title" href="{{ route('volunteers.show', $opportunity) }}">{{ $opportunity->title }}</a></td>
                                <td data-label="Event">{{ $opportunity->event?->title }}</td>
                                <td data-label="Slots filled" class="font-monospace">{{ $opportunity->accepted_count }} / {{ $opportunity->slots_needed }}</td>
                                <td data-label="Status"><x-status.volunteer :status="$opportunity->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$opportunities" />
    @endif
@endsection
