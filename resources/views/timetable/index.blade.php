@extends('layouts.app')

@section('content')
@include('timetable._styles')
@php
    $isLesson = $kind === 'lesson';
    $kindLabel = $isLesson ? 'Lesson' : \App\Models\AssessmentTimetableEntry::kindLabel($kind);
    $plural = $isLesson ? 'Lessons' : ($kind === 'exam' ? 'Exams' : 'Tests');
    $anyPublished = $isLesson ? false : $counts->sum(fn ($row) => $row->published > 0);
@endphp
<div class="container-fluid tt-wrap">
    @include('partials.breadcrumbs', ['crumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Timetable'],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">Timetable</h1>
            <p class="tt-sub">{{ $term }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        <form method="GET" action="{{ route('timetable.index') }}" class="tt-term">
            <input type="hidden" name="kind" value="{{ $kind }}">
            <label for="term">Term</label>
            <select name="term" id="term" class="form-control form-control-sm" onchange="this.form.submit()">
                @foreach($terms as $option)
                    <option value="{{ $option }}" {{ $term === $option ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($subjects === 0)
        <div class="alert alert-warning">
            No subjects yet — <a href="{{ route('subjects.index') }}">add subjects</a> before generating.
        </div>
    @endif

    @if($isLesson)
        {{-- ======================= LESSONS: controls above the shared table ======================= --}}
        <div class="row">
            <div class="col-lg-5">
                <div class="tt-panel">
                    <div class="tt-panel-head"><h2 class="tt-panel-title">Grid size</h2></div>
                    <div class="tt-panel-body">
                        <form method="POST" action="{{ route('timetable.settings') }}">
                            @csrf
                            <div class="form-row">
                                <div class="col tt-field">
                                    <label for="days_per_week" class="tt-label">Days per week</label>
                                    <input type="number" min="1" max="7" name="days_per_week" id="days_per_week"
                                           class="form-control" value="{{ $days }}" required>
                                </div>
                                <div class="col tt-field">
                                    <label for="periods_per_day" class="tt-label">Periods per day</label>
                                    <input type="number" min="1" max="12" name="periods_per_day" id="periods_per_day"
                                           class="form-control" value="{{ $periods }}" required>
                                </div>
                            </div>
                            <button class="tt-btn tt-btn-ghost">Save grid size</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="tt-panel">
                    <div class="tt-panel-head"><h2 class="tt-panel-title">Actions for {{ $term }}</h2></div>
                    <div class="tt-panel-body">
                        <div class="d-flex flex-wrap" style="gap:.5rem">
                            <form method="POST" action="{{ route('timetable.generate') }}"
                                  onsubmit="return confirm('Generate a fresh week for every class in {{ $term }}? Existing cells for this term are replaced.')">
                                @csrf
                                <input type="hidden" name="term" value="{{ $term }}">
                                <button class="tt-btn tt-btn-primary" {{ $subjects === 0 ? 'disabled' : '' }}>Generate whole school</button>
                            </form>

                            <form method="POST" action="{{ route('timetable.publish') }}">
                                @csrf
                                <input type="hidden" name="term" value="{{ $term }}">
                                <input type="hidden" name="action" value="publish">
                                <button class="tt-btn tt-btn-success">Confirm &amp; publish to teachers</button>
                            </form>

                            <form method="POST" action="{{ route('timetable.publish') }}">
                                @csrf
                                <input type="hidden" name="term" value="{{ $term }}">
                                <input type="hidden" name="action" value="unpublish">
                                <button class="tt-btn tt-btn-ghost">Hide from teachers</button>
                            </form>

                            <form method="POST" action="{{ route('timetable.clear') }}"
                                  onsubmit="return confirm('Clear the whole {{ $term }} timetable for the school? This cannot be undone.')">
                                @csrf
                                <input type="hidden" name="term" value="{{ $term }}">
                                <button class="tt-btn tt-btn-danger">Clear {{ $term }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- ======================= TESTS / EXAMS: controls above the shared table ======================= --}}
        <div class="row">
            <div class="col-lg-7">
                <div class="tt-panel">
                    <div class="tt-panel-head">
                        <h2 class="tt-panel-title">Generate {{ strtolower($kindLabel) }} schedule</h2>
                        <span class="tt-chip {{ $anyPublished ? 'tt-chip-ok' : 'tt-chip-draft' }}">
                            {{ $anyPublished ? 'Published' : 'Draft' }}
                        </span>
                    </div>
                    <div class="tt-panel-body">
                        <form method="POST" action="{{ route('timetable.assessment.generate') }}"
                              onsubmit="return confirm('Generate a fresh {{ strtolower($kindLabel) }} schedule for {{ $term }}? Existing draft sittings for this scope are replaced.')">
                            @csrf
                            <input type="hidden" name="kind" value="{{ $kind }}">
                            <input type="hidden" name="term" value="{{ $term }}">
                            <div class="form-row">
                                <div class="col-sm-4 tt-field">
                                    <label class="tt-label" for="class_id">Scope</label>
                                    <select name="class_id" id="class_id" class="form-control">
                                        <option value="">Whole school</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-4 tt-field">
                                    <label class="tt-label" for="start_time">First sitting</label>
                                    <input type="time" name="start_time" id="start_time" class="form-control" value="08:00" required>
                                </div>
                                <div class="col-sm-4 tt-field">
                                    <label class="tt-label" for="duration_minutes">Minutes each</label>
                                    <input type="number" name="duration_minutes" id="duration_minutes" class="form-control"
                                           min="15" max="600" value="{{ $defaultDuration }}" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="col-sm-4 tt-field">
                                    <label class="tt-label" for="sessions_per_day">Sittings per day</label>
                                    <input type="number" name="sessions_per_day" id="sessions_per_day" class="form-control"
                                           min="1" max="4" value="2" required>
                                </div>
                                <div class="col-sm-4 tt-field">
                                    <label class="tt-label" for="break_minutes">Gap (minutes)</label>
                                    <input type="number" name="break_minutes" id="break_minutes" class="form-control"
                                           min="0" max="180" value="30">
                                </div>
                                <div class="col-sm-4 tt-field d-flex align-items-end">
                                    <button class="tt-btn tt-btn-primary" style="width:100%"
                                            {{ $subjects === 0 || $classes->isEmpty() ? 'disabled' : '' }}>
                                        Generate {{ $plural }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="tt-panel">
                    <div class="tt-panel-head"><h2 class="tt-panel-title">Publish &amp; actions — {{ $term }}</h2></div>
                    <div class="tt-panel-body">
                        <div class="d-flex flex-wrap" style="gap:.5rem">
                            <form method="POST" action="{{ route('timetable.assessment.publish') }}">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $kind }}">
                                <input type="hidden" name="term" value="{{ $term }}">
                                <input type="hidden" name="action" value="publish">
                                <button class="tt-btn tt-btn-success">Publish all</button>
                            </form>
                            <form method="POST" action="{{ route('timetable.assessment.publish') }}">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $kind }}">
                                <input type="hidden" name="term" value="{{ $term }}">
                                <input type="hidden" name="action" value="unpublish">
                                <button class="tt-btn tt-btn-ghost">Hide all</button>
                            </form>
                            <form method="POST" action="{{ route('timetable.assessment.clear') }}"
                                  onsubmit="return confirm('Clear all {{ strtolower($kindLabel) }} sittings for {{ $term }}? This cannot be undone.')">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $kind }}">
                                <input type="hidden" name="term" value="{{ $term }}">
                                <button class="tt-btn tt-btn-danger">Clear all</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ======================= ONE TABLE: Lessons / Tests / Exams tabs live in its header ======================= --}}
    <div class="tt-panel">
        <div class="tt-panel-head">
            <div class="d-flex align-items-center flex-wrap" style="gap:.75rem">
                <h2 class="tt-panel-title">Classes — {{ $term }}</h2>
                <nav class="tt-seg" aria-label="Timetable type">
                    <a href="{{ route('timetable.index', ['term' => $term, 'kind' => 'lesson']) }}"
                       class="{{ $kind === 'lesson' ? 'is-active' : '' }}" @if($kind === 'lesson') aria-current="page" @endif>Lessons</a>
                    <a href="{{ route('timetable.index', ['term' => $term, 'kind' => 'test']) }}"
                       class="{{ $kind === 'test' ? 'is-active' : '' }}" @if($kind === 'test') aria-current="page" @endif>Tests</a>
                    <a href="{{ route('timetable.index', ['term' => $term, 'kind' => 'exam']) }}"
                       class="{{ $kind === 'exam' ? 'is-active' : '' }}" @if($kind === 'exam') aria-current="page" @endif>Exams</a>
                </nav>
            </div>
            <div class="d-flex flex-wrap" style="gap:.5rem">
                @unless($isLesson)
                    <a href="{{ route('timetable.assessment.grid.school', ['term' => $term, 'kind' => $kind]) }}"
                       class="tt-btn tt-btn-ghost tt-btn-sm">Whole-school grid</a>
                @endunless
                <a href="{{ route('timetable.classes', ['term' => $term, 'kind' => $kind]) }}"
                   class="tt-btn tt-btn-ghost tt-btn-sm">View / print classes</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="tt-table">
                <thead>
                    <tr>
                        <th>Class</th>
                        @if($isLesson)
                            <th>Cells filled</th>
                        @else
                            <th>Papers</th>
                            <th>Dates</th>
                        @endif
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        @php $row = $counts[$class->id] ?? null; @endphp
                        <tr>
                            <td><strong>{{ $class->name }}</strong></td>
                            @if($isLesson)
                                <td>{{ $row->cells ?? 0 }} / {{ $days * $periods }}</td>
                            @else
                                <td>{{ $row->cells ?? 0 }}</td>
                                <td>
                                    @if($row && $row->first_date)
                                        {{ \Carbon\Carbon::parse($row->first_date)->format('j M') }} – {{ \Carbon\Carbon::parse($row->last_date)->format('j M Y') }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endif
                            <td>
                                @if($row && $row->published > 0)
                                    <span class="tt-chip tt-chip-ok">Published</span>
                                @else
                                    <span class="tt-chip tt-chip-draft">Draft</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if($isLesson)
                                    <a href="{{ route('timetable.grid', ['class' => $class->id, 'term' => $term]) }}"
                                       class="tt-btn tt-btn-ghost tt-btn-sm">Open</a>
                                    <form method="POST" action="{{ route('timetable.generate') }}" class="d-inline"
                                          onsubmit="return confirm('Regenerate only {{ $class->name }} for {{ $term }}?')">
                                        @csrf
                                        <input type="hidden" name="term" value="{{ $term }}">
                                        <input type="hidden" name="class_id" value="{{ $class->id }}">
                                        <button class="tt-btn tt-btn-ghost tt-btn-sm">Regenerate</button>
                                    </form>
                                @else
                                    <a href="{{ route('timetable.assessment.edit', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
                                       class="tt-btn tt-btn-ghost tt-btn-sm">Open schedule</a>
                                    <a href="{{ route('timetable.assessment.grid', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
                                       class="tt-btn tt-btn-ghost tt-btn-sm">Grid</a>
                                    <form method="POST" action="{{ route('timetable.assessment.generate') }}" class="d-inline"
                                          onsubmit="return confirm('Regenerate {{ $class->name }} {{ strtolower($kindLabel) }}s for {{ $term }}?')">
                                        @csrf
                                        <input type="hidden" name="kind" value="{{ $kind }}">
                                        <input type="hidden" name="term" value="{{ $term }}">
                                        <input type="hidden" name="class_id" value="{{ $class->id }}">
                                        <button class="tt-btn tt-btn-ghost tt-btn-sm">Regenerate</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isLesson ? 4 : 5 }}"><div class="tt-empty"><strong>No classes yet</strong>Add classes before generating the timetable.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
