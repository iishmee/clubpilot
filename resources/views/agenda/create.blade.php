@extends('layouts.app')

@section('title', 'Add session · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('agenda.index', $event) }}"><x-icon name="arrow-left" size="14" />Agenda</a>
    <x-page-header title="Add a session">
        <a href="{{ route('agenda.index', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
    </x-page-header>

    <form class="card card-body cp-form-card" method="POST" action="{{ route('agenda.store', $event) }}">
        @csrf
        @include('agenda.form-fields', ['session' => null])
        <div class="cp-form-actions">
            <button class="btn btn-primary">Add session</button>
            <a class="btn btn-outline-secondary" href="{{ route('agenda.index', $event) }}">Cancel</a>
        </div>
    </form>
@endsection
