@extends('layouts.app')

@section('title', $announcement->title.' · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('announcements.index') }}"><x-icon name="arrow-left" size="14" />Announcements</a>
    <x-page-header :eyebrow="$announcement->club_name ?: 'All clubs'" :title="$announcement->title">
        {{ $announcement->author?->name ?? 'Former user' }} · {{ $announcement->created_at->format('M j, Y H:i') }}
        <x-slot:actions>
            <x-status tone="info" icon="users" size="lg">{{ ['all' => 'Everyone', 'organizers' => 'Organizers', 'members' => 'Members'][$announcement->audience] ?? $announcement->audience }}</x-status>
        </x-slot:actions>
    </x-page-header>

    <section class="card card-body mb-4">
        {!! nl2br(e($announcement->body)) !!}
    </section>

    @can('delete', $announcement)
        <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" data-confirm="Delete this announcement? Recipients will lose its notification.">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger"><x-icon name="trash" />Delete announcement</button>
        </form>
    @endcan
@endsection