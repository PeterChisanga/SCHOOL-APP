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
        ['label' => 'Whole-school ' . strtolower($kindLabel) . ' grid'],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">{{ $kindLabel }} timetable — whole school</h1>
            <p class="tt-sub">{{ $term }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        <div class="d-flex flex-wrap tt-no-print align-items-center" style="gap:.5rem">
            <form method="GET" action="{{ route('timetable.assessment.grid.school') }}" class="tt-term">
                <input type="hidden" name="kind" value="{{ $kind }}">
                <label for="term" class="sr-only">Term</label>
                <select name="term" id="term" class="form-control form-control-sm" onchange="this.form.submit()">
                    @foreach(\App\Models\TimetableEntry::TERMS as $option)
                        <option value="{{ $option }}" {{ $term === $option ? 'selected' : '' }}>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="tt-btn tt-btn-ghost tt-btn-sm" onclick="window.print()">Print</button>
            @if(in_array(Auth::user()->user_type, ['admin', 'secretary'], true))
                <a href="{{ route('timetable.index', ['term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-ghost tt-btn-sm">← Timetable</a>
            @endif
        </div>
    </div>

    <div class="tt-panel">
        <div class="tt-panel-head">
            <div class="d-flex align-items-center flex-wrap" style="gap:.75rem">
                <h2 class="tt-panel-title">All classes — {{ $entries->count() }} paper(s)</h2>
                <nav class="tt-seg tt-no-print" aria-label="Timetable type">
                    <a href="{{ route('timetable.assessment.grid.school', ['term' => $term, 'kind' => 'test']) }}"
                       class="{{ $kind === 'test' ? 'is-active' : '' }}" @if($kind === 'test') aria-current="page" @endif>Tests</a>
                    <a href="{{ route('timetable.assessment.grid.school', ['term' => $term, 'kind' => 'exam']) }}"
                       class="{{ $kind === 'exam' ? 'is-active' : '' }}" @if($kind === 'exam') aria-current="page" @endif>Exams</a>
                </nav>
            </div>
            <span class="tt-chip {{ $entries->whereNotNull('published_at')->isNotEmpty() ? 'tt-chip-ok' : 'tt-chip-draft' }}">
                {{ $entries->whereNotNull('published_at')->isNotEmpty() ? 'Published' : 'Draft' }}
            </span>
        </div>

        @if($classes->isEmpty() || $entries->isEmpty())
            <div class="tt-empty">
                <strong>No {{ strtolower($kindLabel) }} timetable yet</strong>
                Nothing generated for {{ $term }} so far.
            </div>
        @else
            <div class="tt-grid-wrap">
                <table class="tt-cal">
                    <thead>
                        <tr>
                            <th scope="col">Class</th>
                            @foreach($dates as $date)
                                @php $day = \Carbon\Carbon::parse($date); @endphp
                                <th scope="col">
                                    {{ $day->format('D j M') }}
                                    <span class="tt-cal-day">{{ $day->format('Y') }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($classes as $class)
                            <tr>
                                <th scope="row">{{ $class->name }}</th>
                                @foreach($dates as $date)
                                    @php $cellEntries = $cells->get($class->id . '|' . $date, collect()); @endphp
                                    <td class="tt-cell">
                                        @forelse($cellEntries as $entry)
                                            <span class="tt-cal-paper">
                                                <span class="tt-cal-time">{{ $entry->startLabel() }}</span>
                                                <span class="tt-cal-sub">{{ optional($entry->subject)->name ?? 'Unassigned subject' }}</span>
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
