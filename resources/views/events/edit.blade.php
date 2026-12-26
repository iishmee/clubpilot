@extends('layouts.app')

@section('title', 'Edit event proposal · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.show', $event) }}"><x-icon name="arrow-left" size="14" />{{ $event->title ?: 'Untitled legacy event' }}</a>
    <x-page-header title="Edit event proposal" />
    <form class="card card-body cp-form-card" method="POST" action="{{ route('events.update', $event) }}">
        @csrf
        @method('PUT')
        @include('events.form-fields')
        <div class="cp-form-actions">
            <button class="btn btn-primary">Save changes</button>
            <a class="btn btn-outline-secondary" href="{{ route('events.show', $event) }}">Cancel</a>
        </div>
    </form>
@endsection
