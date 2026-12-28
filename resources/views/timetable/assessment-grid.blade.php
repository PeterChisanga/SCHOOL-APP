@extends('layouts.app')

@section('content')
@include('timetable._styles')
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
        ['label' => $kindLabel . ' timetable', 'url' => route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind])],
        ['label' => 'Grid'],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">{{ $kindLabel }} grid — {{ $class->name }}</h1>
            <p class="tt-sub">{{ $term }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        <div class="d-flex flex-wrap tt-no-print" style="gap:.5rem">
            @unless($published)
                <span class="tt-chip tt-chip-draft align-self-center">Not published yet</span>
            @endunless
            <a href="{{ route('timetable.assessment.grid.school', ['term' => $term, 'kind' => $kind]) }}"
               class="tt-btn tt-btn-ghost tt-btn-sm">Whole-school grid</a>
            <a href="{{ route('timetable.assessment.print', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
               target="_blank" class="tt-btn tt-btn-ghost tt-btn-sm">Print</a>
            <a href="{{ route('timetable.assessment.pdf', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
               class="tt-btn tt-btn-primary tt-btn-sm">Download PDF</a>
        </div>
    </div>

    <div class="tt-panel">
        <div class="tt-panel-head">
            <div class="d-flex align-items-center flex-wrap" style="gap:.75rem">
                <h2 class="tt-panel-title">{{ $kindLabel }} grid — {{ $entries->count() }} paper(s)</h2>
                <nav class="tt-seg tt-no-print" aria-label="Timetable type">
                    <a href="{{ route('timetable.class.view', ['class' => $class->id, 'term' => $term]) }}">Lessons</a>
                    <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => 'test']) }}"
                       class="{{ $kind === 'test' ? 'is-active' : '' }}" @if($kind === 'test') aria-current="page" @endif>Tests</a>
                    <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => 'exam']) }}"
                       class="{{ $kind === 'exam' ? 'is-active' : '' }}" @if($kind === 'exam') aria-current="page" @endif>Exams</a>
                </nav>
            </div>
            <div class="tt-view-toggle tt-no-print">
                <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}">List</a>
                <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" class="is-active">Grid</a>
            </div>
        </div>

        @if($entries->isEmpty())
            <div class="tt-empty">
                <strong>No {{ strtolower($kindLabel) }} schedule yet</strong>
                Nothing generated for {{ $term }} so far.
            </div>
        @else
            <div class="tt-grid-wrap">
                <table class="tt-cal">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            @foreach($times as $time)
                                <th scope="col">{{ $time }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dates as $date)
                            @php $day = \Carbon\Carbon::parse($date); @endphp
                            <tr>
                                <th scope="row">
                                    <span class="tt-cal-sub">{{ $day->format('D j M') }}</span>
                                    <span class="tt-cal-day">{{ $day->format('Y') }}</span>
                                </th>
                                @foreach($times as $time)
                                    @php $cellEntries = $cells->get($date . '|' . $time, collect()); @endphp
                                    <td class="tt-cell">
                                        @forelse($cellEntries as $entry)
                                            <span class="tt-cal-paper">
                                                <span class="tt-cal-sub">{{ optional($entry->subject)->name ?? 'Unassigned subject' }}</span>
                                                <span class="tt-cal-time">{{ $entry->startLabel() }}–{{ $entry->endLabel() }}</span>
                                                <span class="tt-cal-meta">
                                                    {{ optional($entry->teacher)->first_name ? optional($entry->teacher)->first_name . ' ' . optional($entry->teacher)->last_name : 'No invigilator' }}
                                                    @if($entry->venue) · {{ $entry->venue }} @endif
                                                </span>
                                            </span>
                                        @empty
                                            <span class="tt-cal-empty">—</span>
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
