@extends('layouts.app')

@section('title', 'Edit session · ClubPilot')

@section('content')
    <h1 class="h2">Edit session</h1>
    <p class="text-muted">
        <a href="{{ route('agenda.index', $event) }}">{{ $event->title ?: 'Untitled event' }}</a>
        · {{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}
    </p>

    <form method="POST" action="{{ route('agenda.update', $session) }}">
        @csrf
        @method('PUT')
        @include('agenda.form-fields')
        <button class="btn btn-primary">Save changes</button>
        <a class="btn btn-link" href="{{ route('agenda.index', $event) }}">Cancel</a>
    </form>
@endsection
