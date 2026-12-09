@extends('layouts.app')

@section('title', 'Proposal review · ClubPilot')

@section('content')
    <x-page-header eyebrow="Review" title="Proposals awaiting review">
        Approve, request a revision or reject submitted event proposals.
    </x-page-header>
    @forelse ($events as $event)
        <article class="card card-body cp-list-card mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div class="min-w-0">
                    <p class="cp-eyebrow mb-1">{{ $event->club_name ?: 'Unassigned' }}</p>
                    <h2 class="cp-card-title"><a class="text-reset" href="{{ route('events.show', $event) }}">{{ $event->title ?: 'Untitled legacy event' }}</a></h2>
                </div>
                <x-status.event :status="$event->proposal_status" />
            </div>
            <ul class="cp-meta mb-2">
                <li><x-icon name="user" size="14" />Submitted by {{ $event->organizer?->name ?? 'Unassigned' }}</li>
                <li><x-icon name="send" size="14" />{{ $event->submitted_at?->format('M j, Y H:i') }}</li>
            </ul>
            <p class="mb-3 text-body-secondary">{{ str($event->description)->limit(280) }}</p>
            <div>
                <a class="btn btn-primary btn-sm" href="{{ route('events.show', $event) }}">Review proposal<x-icon name="arrow-right" size="14" /></a>
            </div>
        </article>
    @empty
        <x-empty-state icon="check-circle" title="You’re all caught up">
            No proposals are awaiting review.
        </x-empty-state>
    @endforelse
    <x-pagination :paginator="$events" />
@endsection
