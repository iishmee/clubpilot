@extends('layouts.app')

@section('title', 'Announcements · ClubPilot')

@section('content')
    <x-page-header eyebrow="Communication" title="Announcements">
        News and updates from club organizers and administrators.
        @can('create', \App\Models\Announcement::class)
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('announcements.create') }}"><x-icon name="plus" />New announcement</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @if ($announcements->isEmpty())
        <x-empty-state icon="message" title="No announcements yet">
            Updates from your clubs will appear here.
        </x-empty-state>
    @else
        @foreach ($announcements as $announcement)
            <article class="card card-body cp-list-card mb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <a class="cp-row-title" href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                        <p class="cp-meta mb-0">{{ $announcement->club_name ?: 'All clubs' }} · {{ $announcement->author?->name ?? 'Former user' }} · {{ $announcement->created_at->format('M j, Y H:i') }}</p>
                    </div>
                    <x-status tone="info" icon="users">{{ ['all' => 'Everyone', 'organizers' => 'Organizers', 'members' => 'Members'][$announcement->audience] ?? $announcement->audience }}</x-status>
                </div>
            </article>
        @endforeach
        <x-pagination :paginator="$announcements" />
    @endif
@endsection