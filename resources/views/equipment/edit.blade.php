@extends('layouts.app')

@section('title', 'Edit equipment · ClubPilot')

@section('content')
<x-page-header title="Edit equipment">{{ $equipment->club?->name }}</x-page-header>
<form method="POST" action="{{ route('equipment.update', $equipment) }}" class="card card-body cp-form-card">
    @csrf
    @method('PUT')
    @foreach (['name' => 'Equipment name', 'category' => 'Category', 'quantity' => 'Quantity', 'item_condition' => 'Condition'] as $field => $label)
        <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label>
        <input class="form-control" type="{{ $field === 'quantity' ? 'number' : 'text' }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $equipment->{$field}) }}" @if ($field !== 'category') required @endif @if ($field === 'quantity') min="1" @endif>
        <x-field-error :name="$field" /></div>
    @endforeach
    <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" name="description" id="description" maxlength="2000">{{ old('description', $equipment->description) }}</textarea><x-field-error name="description" /></div>
    <div><button class="btn btn-primary">Save equipment</button><a class="btn btn-outline-secondary" href="{{ route('equipment.show', $equipment) }}">Cancel</a></div>
</form>
@endsection
