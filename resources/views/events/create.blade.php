@extends('layouts.app')

@section('title', 'New event proposal · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.index') }}"><x-icon name="arrow-left" size="14" />Event proposals</a>
    <x-page-header title="New event proposal">
        Your proposal is saved as a draft. You can submit it for review afterwards.
    </x-page-header>
    <form class="card card-body cp-form-card" method="POST" action="{{ route('events.store') }}">
        @csrf
        @include('events.form-fields')
        <div class="cp-form-actions">
            <button class="btn btn-primary">Save draft</button>
            <a class="btn btn-outline-secondary" href="{{ route('events.index') }}">Cancel</a>
        </div>
    </form>
@endsection
