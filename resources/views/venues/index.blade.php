@extends('layouts.app')

@section('title', 'Venues · ClubPilot')

@section('content')
    <x-page-header eyebrow="Manage" title="Venues">
        Spaces that organizers can request for approved events.
        @if (auth()->user()->isAdmin())
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('venues.create') }}"><x-icon name="plus" />Add venue</a>
            </x-slot:actions>
        @endif
    </x-page-header>
    @if ($venues->isEmpty())
        <x-empty-state icon="building" title="No venues yet">
            @if (auth()->user()->isAdmin())
                Add the rooms and halls your clubs can book. Organizers will be able to request them for approved events.
            @else
                No venues have been added yet. An administrator needs to add them before you can request one.
            @endif
            @if (auth()->user()->isAdmin())
                <x-slot:actions>
                    <a class="btn btn-primary" href="{{ route('venues.create') }}"><x-icon name="plus" />Add venue</a>
                </x-slot:actions>
            @endif
        </x-empty-state>
    @else
        <div class="card cp-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle cp-table cp-table-stack">
                    <thead><tr><th>Name</th><th>Location</th><th class="text-lg-end">Capacity</th><th>Availability</th></tr></thead>
                    <tbody>
                        @foreach ($venues as $venue)
                            <tr>
                                <td class="cp-cell-primary"><span class="cp-row-title">{{ $venue->name }}</span></td>
                                <td data-label="Location">{{ $venue->location }}</td>
                                <td data-label="Capacity" class="text-lg-end font-monospace">{{ $venue->capacity }}</td>
                                <td data-label="Availability">
                                    @if ($venue->availability_status === 'available')
                                        <x-status tone="success" icon="check">{{ str($venue->availability_status)->title() }}</x-status>
                                    @else
                                        <x-status tone="neutral" icon="ban">{{ str($venue->availability_status)->title() }}</x-status>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$venues" />
    @endif
@endsection
