@extends('layouts.app')

@section('content')
@include('timetable._styles')
<div class="container-fluid tt-wrap">
    @include('partials.breadcrumbs', ['crumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Timetable', 'url' => route('timetable.index', ['term' => $term, 'kind' => $kind])],
        ['label' => $class->name, 'url' => route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind])],
        ['label' => 'Edit ' . strtolower($kindLabel) . 's'],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">{{ $kindLabel }} schedule — {{ $class->name }}</h1>
            <p class="tt-sub">{{ $term }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <a href="{{ route('timetable.index', ['term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-ghost tt-btn-sm">← Timetable</a>
            <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-ghost tt-btn-sm">Grid</a>
            <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-ghost tt-btn-sm">Read-only view</a>
            <a href="{{ route('timetable.assessment.print', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" target="_blank" class="tt-btn tt-btn-ghost tt-btn-sm">Print</a>
            <a href="{{ route('timetable.assessment.pdf', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-primary tt-btn-sm">Download PDF</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="tt-panel">
        <div class="tt-panel-head">
            <h2 class="tt-panel-title">Schedule — {{ $entries->count() }} sitting(s)</h2>
            <span class="tt-chip {{ $published ? 'tt-chip-ok' : 'tt-chip-draft' }}">{{ $published ? 'Published' : 'Draft' }}</span>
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
                            <span class="tt-paper-actions">
                                <form method="POST" action="{{ route('timetable.assessment.destroy', ['class' => $class->id, 'entry' => $entry->id]) }}"
                                      onsubmit="return confirm('Remove {{ optional($entry->subject)->name ?? 'this sitting' }} on {{ \Carbon\Carbon::parse($date)->format('j M') }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="tt-btn tt-btn-danger tt-btn-sm">Remove</button>
                                </form>
                            </span>
                            <details>
                                <summary>Edit sitting</summary>
                                <form method="POST" action="{{ route('timetable.assessment.update', ['class' => $class->id, 'entry' => $entry->id]) }}" class="mt-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="kind" value="{{ $kind }}">
                                    <input type="hidden" name="term" value="{{ $term }}">
                                    <div class="form-row">
                                        <div class="col-md-2 tt-field">
                                            <label class="tt-label">Date</label>
                                            <input type="date" name="assessment_date" class="form-control" value="{{ $entry->assessment_date->format('Y-m-d') }}" required>
                                        </div>
                                        <div class="col-md-2 tt-field">
                                            <label class="tt-label">Start</label>
                                            <input type="time" name="start_time" class="form-control" value="{{ $entry->startLabel() }}" required>
                                        </div>
                                        <div class="col-md-2 tt-field">
                                            <label class="tt-label">Minutes</label>
                                            <input type="number" name="duration_minutes" class="form-control" min="15" max="600" value="{{ $entry->duration_minutes }}" required>
                                        </div>
                                        <div class="col-md-3 tt-field">
                                            <label class="tt-label">Subject</label>
                                            <select name="subject_id" class="form-control">
                                                <option value="">—</option>
                                                @foreach($subjects as $subject)
                                                    <option value="{{ $subject->id }}" {{ (int) $entry->subject_id === (int) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3 tt-field">
                                            <label class="tt-label">Invigilator</label>
                                            <select name="teacher_id" class="form-control">
                                                <option value="">—</option>
                                                @foreach($teachers as $teacher)
                                                    <option value="{{ $teacher->id }}" {{ (int) $entry->teacher_id === (int) $teacher->id ? 'selected' : '' }}>{{ $teacher->first_name }} {{ $teacher->last_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="col-md-4 tt-field">
                                            <label class="tt-label">Venue</label>
                                            <input type="text" name="venue" class="form-control" maxlength="120" value="{{ $entry->venue }}">
                                        </div>
                                        <div class="col-md-8 tt-field d-flex align-items-end">
                                            <button class="tt-btn tt-btn-primary">Save changes</button>
                                        </div>
                                    </div>
                                </form>
                            </details>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="tt-empty">
                    <strong>No {{ strtolower($kindLabel) }} sittings yet</strong>
                    Generate a schedule from the Timetable page, or add a sitting below.
                </div>
            @endforelse
        </div>
    </div>

    <div class="tt-panel">
        <div class="tt-panel-head"><h2 class="tt-panel-title">Add a sitting</h2></div>
        <div class="tt-panel-body">
            <form method="POST" action="{{ route('timetable.assessment.store', ['class' => $class->id]) }}">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind }}">
                <input type="hidden" name="term" value="{{ $term }}">
                <div class="form-row">
                    <div class="col-md-2 tt-field">
                        <label class="tt-label" for="add_date">Date</label>
                        <input type="date" name="assessment_date" id="add_date" class="form-control" value="{{ old('assessment_date') }}" required>
                    </div>
                    <div class="col-md-2 tt-field">
                        <label class="tt-label" for="add_start">Start</label>
                        <input type="time" name="start_time" id="add_start" class="form-control" value="{{ old('start_time', '08:00') }}" required>
                    </div>
                    <div class="col-md-2 tt-field">
                        <label class="tt-label" for="add_minutes">Minutes</label>
                        <input type="number" name="duration_minutes" id="add_minutes" class="form-control" min="15" max="600"
                               value="{{ old('duration_minutes', $kind === 'exam' ? 120 : 60) }}" required>
                    </div>
                    <div class="col-md-3 tt-field">
                        <label class="tt-label" for="add_subject">Subject</label>
                        <select name="subject_id" id="add_subject" class="form-control">
                            <option value="">—</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ (int) old('subject_id') === (int) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 tt-field">
                        <label class="tt-label" for="add_teacher">Invigilator</label>
                        <select name="teacher_id" id="add_teacher" class="form-control">
                            <option value="">—</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}" {{ (int) old('teacher_id') === (int) $teacher->id ? 'selected' : '' }}>{{ $teacher->first_name }} {{ $teacher->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="col-md-4 tt-field">
                        <label class="tt-label" for="add_venue">Venue</label>
                        <input type="text" name="venue" id="add_venue" class="form-control" maxlength="120"
                               value="{{ old('venue', $class->name) }}" placeholder="{{ $class->name }}">
                    </div>
                    <div class="col-md-8 tt-field d-flex align-items-end">
                        <button class="tt-btn tt-btn-primary">Add sitting</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
