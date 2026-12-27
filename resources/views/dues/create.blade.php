@extends('layouts.app')

@section('title', 'Create Club Fee · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="mb-4">

        <a href="{{ route('dues.index') }}"
           class="btn btn-outline-secondary">

            Back to Dues Management

        </a>

    </div>

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card shadow-sm border-0">

                <div class="card-body p-4">

                    <h2 class="mb-2">Create Club Fee</h2>

                    <p class="text-muted mb-4">

                        Create a fee for all currently active
                        members of the selected club.

                    </p>

                    <form method="POST"
                          action="{{ route('dues.store') }}">

                        @csrf

                        <div class="mb-3">

                            <label for="club_id"
                                   class="form-label fw-semibold">

                                Select Club

                            </label>

                            <select name="club_id"
                                    id="club_id"
                                    class="form-select"
                                    required>

                                <option value="">Choose a club</option>

                                @foreach($clubs as $club)

                                    <option value="{{ $club->id }}"
                                        @selected(old('club_id') == $club->id)
                                        @disabled($club->active_members_count === 0)>

                                        {{ $club->name }}
                                        ({{ $club->active_members_count }} active members)

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="mb-3">

                            <label for="title"
                                   class="form-label fw-semibold">

                                Fee Title

                            </label>

                            <input type="text"
                                   name="title"
                                   id="title"
                                   class="form-control"
                                   value="{{ old('title') }}"
                                   maxlength="150"
                                   placeholder="Example: Annual Membership Fee"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label for="type"
                                   class="form-label fw-semibold">

                                Fee Type

                            </label>

                            <select name="type"
                                    id="type"
                                    class="form-select"
                                    required>

                                @foreach($feeTypes as $value => $label)

                                    <option value="{{ $value }}"
                                        @selected(old('type', 'membership') === $value)>

                                        {{ $label }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="mb-3">

                            <label for="amount"
                                   class="form-label fw-semibold">

                                Amount Per Member

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">৳</span>

                                <input type="number"
                                       name="amount"
                                       id="amount"
                                       class="form-control"
                                       value="{{ old('amount') }}"
                                       min="0.01"
                                       max="99999999.99"
                                       step="0.01"
                                       placeholder="500.00"
                                       required>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="due_date"
                                   class="form-label fw-semibold">

                                Payment Deadline

                            </label>

                            <input type="date"
                                   name="due_date"
                                   id="due_date"
                                   class="form-control"
                                   value="{{ old('due_date') }}"
                                   min="{{ today()->format('Y-m-d') }}"
                                   required>

                        </div>

                        <div class="mb-4">

                            <label for="description"
                                   class="form-label fw-semibold">

                                Description (Optional)

                            </label>

                            <textarea name="description"
                                      id="description"
                                      class="form-control"
                                      rows="4"
                                      maxlength="2000"
                                      placeholder="Enter the purpose of this fee.">{{ old('description') }}</textarea>

                        </div>

                        <div class="alert alert-info">

                            This fee will be assigned automatically
                            to all currently active members of
                            the selected club.

                        </div>

                        @php

                            $hasActiveMembers = $clubs->contains(
                                fn ($club) => $club->active_members_count > 0
                            );

                        @endphp

                        @if(!$hasActiveMembers)

                            <div class="alert alert-warning">

                                No clubs with active members are available.

                            </div>

                        @endif

                        <div class="d-flex flex-wrap gap-2">

                            <button type="submit"
                                    class="btn btn-primary"
                                    @disabled(!$hasActiveMembers)
                                    onclick="return confirm('Assign this fee to all active members of the selected club?')">

                                Create and Assign Fee

                            </button>

                            <a href="{{ route('dues.index') }}"
                               class="btn btn-outline-secondary">

                                Cancel

                            </a>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection
