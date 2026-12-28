@extends('layouts.app')

@section('content')
@include('timetable._styles')
@php $isStaff = in_array(Auth::user()->user_type, ['admin', 'secretary'], true); @endphp
<div class="container-fluid tt-wrap">
    @php
    $ttHome = match (Auth::user()->user_type) {
        'admin' => route('timetable.index', ['term' => $term, 'kind' => $kind]),
        'secretary' => route('timetable.classes', ['term' => $term, 'kind' => $kind]),
        default => route('timetable.mine'),
    };
@endphp
    @include('partials.breadcrumbs', ['crumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Timetable', 'url' => $ttHome],
        ['label' => $class->name, 'url' => route('timetable.class.view', ['class' => $class->id, 'term' => $term])],
        ['label' => $kindLabel . ' timetable'],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">{{ $kindLabel }} timetable — {{ $class->name }}</h1>
            <p class="tt-sub">{{ $term }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            @unless($published)
                <span class="tt-chip tt-chip-draft align-self-center">Not published yet</span>
            @endunless
            <a href="{{ route('timetable.assessment.print', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
               target="_blank" class="tt-btn tt-btn-ghost tt-btn-sm">Print</a>
            <a href="{{ route('timetable.assessment.pdf', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
               class="tt-btn tt-btn-primary tt-btn-sm">Download PDF</a>
            <a href="{{ route('timetable.assessment.grid.school', ['term' => $term, 'kind' => $kind]) }}"
               class="tt-btn tt-btn-ghost tt-btn-sm">Whole-school grid</a>
            @if($isStaff)
                <a href="{{ route('timetable.classes', ['term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-ghost tt-btn-sm">All classes</a>
            @else
                <a href="{{ route('timetable.mine') }}" class="tt-btn tt-btn-ghost tt-btn-sm">My timetable</a>
            @endif
        </div>
    </div>

    <nav class="tt-seg" aria-label="Timetable type">
        <a href="{{ route('timetable.class.view', ['class' => $class->id, 'term' => $term]) }}">Lessons</a>
        <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => 'test']) }}"
           class="{{ $kind === 'test' ? 'is-active' : '' }}" @if($kind === 'test') aria-current="page" @endif>Tests</a>
        <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => 'exam']) }}"
           class="{{ $kind === 'exam' ? 'is-active' : '' }}" @if($kind === 'exam') aria-current="page" @endif>Exams</a>
    </nav>

    <div class="tt-panel">
        <div class="tt-panel-head">
            <h2 class="tt-panel-title">{{ $kindLabel }} schedule — {{ $entries->count() }} paper(s)</h2>
            <div class="tt-view-toggle">
                <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" class="is-active">List</a>
                <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}">Grid</a>
            </div>
        </div>
        <div class="tt-panel-body">
            @forelse($entries->groupBy(fn ($entry) => $entry->assessment_date->toDateString()) as $date => $dayEntries)
                <div class="tt-day">
                    <div class="tt-day-head">
                        <span class="tt-day-date">{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</span>
                        <span class="tt-day-name">{{ $dayEntries->count() }} paper(s)</span>
                    </div>
                    @foreach($dayEntries as $entry)
                        <div class="tt-paper">
                            <span class="tt-paper-time">
                                {{ $entry->startLabel() }} – {{ $entry->endLabel() }}
                                <span class="tt-paper-duration">{{ $entry->duration_minutes }} min</span>
                            </span>
                            <span class="tt-paper-sub">{{ optional($entry->subject)->name ?? 'Unassigned subject' }}</span>
                            <span class="tt-paper-meta">
                                {{ optional($entry->teacher)->first_name ? optional($entry->teacher)->first_name . ' ' . optional($entry->teacher)->last_name : 'No invigilator' }}
                                @if($entry->venue) · {{ $entry->venue }} @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="tt-empty">
                    <strong>No {{ strtolower($kindLabel) }} schedule yet</strong>
                    @if($isStaff)
                        Nothing generated for {{ $term }} so far.
                    @else
                        The school has not published a {{ strtolower($kindLabel) }} timetable for {{ $term }} yet.
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
