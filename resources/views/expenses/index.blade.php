@extends('layouts.app')

@section('title', 'Expense claims · ClubPilot')

@section('content')
    <x-page-header eyebrow="Finance" title="Expense claims">
        {{ auth()->user()->isAdmin() ? 'Review and reimburse expense claims from organizers.' : 'Track the expenses you have claimed for your events.' }}
        @can('create', \App\Models\ExpenseClaim::class)
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('expenses.create') }}"><x-icon name="plus" />New claim</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a @class(['btn btn-sm', 'btn-primary' => $status === null, 'btn-outline-secondary' => $status !== null]) href="{{ route('expenses.index') }}">All</a>
        @foreach (\App\Models\ExpenseClaim::STATUSES as $option)
            <a @class(['btn btn-sm', 'btn-primary' => $status === $option, 'btn-outline-secondary' => $status !== $option]) href="{{ route('expenses.index', ['status' => $option]) }}">{{ ucfirst($option) }}</a>
        @endforeach
    </div>

    @forelse ($claims as $claim)
        <article class="card card-body cp-list-card mb-2">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <a class="cp-row-title" href="{{ route('expenses.show', $claim) }}">{{ $claim->description }}</a>
                    <p class="cp-meta mb-0">{{ $claim->event?->title ?? 'Deleted event' }} · {{ $claim->claimant?->name ?? 'Former user' }} · {{ $claim->expense_date?->format('M j, Y') }}</p>
                </div>
                <div class="text-end">
                    <div class="fw-semibold">{{ number_format((float) $claim->amount, 2) }}</div>
                    <x-status.expense :status="$claim->status" />
                </div>
            </div>
        </article>
    @empty
        <x-empty-state icon="file-text" title="No expense claims">
            Claims will appear here once they are submitted.
        </x-empty-state>
    @endforelse

    <x-pagination :paginator="$claims" />
@endsection