@extends('layouts.app')

@section('title', 'Add session · ClubPilot')

@section('content')
    <h1 class="h2">Add a session</h1>
    <p class="text-muted">
        <a href="{{ route('agenda.index', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
    </p>

    <form method="POST" action="{{ route('agenda.store', $event) }}">
        @csrf
        @include('agenda.form-fields', ['session' => null])
        <button class="btn btn-primary">Add session</button>
        <a class="btn btn-link" href="{{ route('agenda.index', $event) }}">Cancel</a>
    </form>
@endsection
