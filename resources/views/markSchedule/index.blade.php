@extends('layouts.app')

@section('content')
@include('timetable._styles')
<style>
    .ms-wrap { --ms-accent:#2563eb; }
    .ms-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin-bottom:1.25rem; }
    .ms-stat { background:var(--tt-surface); border:1px solid var(--tt-line); border-radius:10px; padding:.75rem .95rem; }
    .ms-stat-label { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--tt-muted); display:block; }
    .ms-stat-value { font-size:1.35rem; font-weight:700; color:var(--tt-ink); line-height:1.2; margin-top:.15rem; font-variant-numeric:tabular-nums; }
    .ms-filters { display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end; }
    .ms-filters .tt-field { margin-bottom:0; flex:1 1 190px; }
    .ms-table-wrap { overflow-x:auto; }
    table.ms-table { width:100%; border-collapse:separate; border-spacing:0; font-size:.85rem; }
    table.ms-table th, table.ms-table td { padding:.6rem .75rem; border-bottom:1px solid var(--tt-row-line); border-right:1px solid var(--tt-row-line); vertical-align:middle; }
    table.ms-table th:last-child, table.ms-table td:last-child { border-right:0; }
    table.ms-table tr:last-child td { border-bottom:0; }
    table.ms-table thead th { background:var(--tt-surface-2); font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--tt-muted); font-weight:700; white-space:nowrap; position:sticky; top:0; z-index:1; }
    table.ms-table tbody td, table.ms-table tfoot td { background:var(--tt-surface); color:var(--tt-ink); }
    table.ms-table .ms-name { font-weight:600; white-space:nowrap; }
    table.ms-table .ms-num { text-align:center; font-variant-numeric:tabular-nums; white-space:nowrap; }
    table.ms-table .ms-total { background:var(--tt-surface-2); font-weight:700; }
    .ms-mark { display:inline-flex; flex-direction:column; align-items:center; line-height:1.15; }
    .ms-mark strong { font-weight:700; }
    .ms-mark small { font-size:.66rem; color:var(--tt-muted); }
    .ms-missing { color:var(--tt-muted); opacity:.55; }
    .ms-grade { display:inline-flex; align-items:center; justify-content:center; min-width:1.5rem; padding:.1rem .4rem; border-radius:6px; font-size:.72rem; font-weight:700; }
    .ms-grade-a { background:#dcfce7; color:#166534; }
    .ms-grade-b { background:#dbeafe; color:#1d4ed8; }
    .ms-grade-c { background:#e0f2fe; color:#0369a1; }
    .ms-grade-d { background:#fef3c7; color:#92400e; }
    .ms-grade-e { background:#ffedd5; color:#9a3412; }
    .ms-grade-f, .ms-grade-none { background:#fee2e2; color:#991b1b; }
    .ms-grade-none { background:var(--tt-chip-draft-bg); color:var(--tt-chip-draft-ink); }
    [data-theme="dark"] .ms-grade-a { background:rgba(22,163,74,.22); color:#86efac; }
    [data-theme="dark"] .ms-grade-b { background:rgba(37,99,235,.25); color:#93c5fd; }
    [data-theme="dark"] .ms-grade-c { background:rgba(3,105,161,.25); color:#7dd3fc; }
    [data-theme="dark"] .ms-grade-d { background:rgba(217,119,6,.22); color:#fcd34d; }
    [data-theme="dark"] .ms-grade-e { background:rgba(234,88,12,.22); color:#fdba74; }
    [data-theme="dark"] .ms-grade-f { background:rgba(220,38,38,.22); color:#fca5a5; }
    [data-theme="dark"] .ms-grade-none { background:var(--tt-chip-draft-bg); color:var(--tt-chip-draft-ink); }
    .ms-paper-meta { display:block; font-size:.66rem; color:var(--tt-muted); font-weight:400; text-transform:none; letter-spacing:0; }
    .ms-assess-list { display:flex; flex-direction:column; gap:.3rem; min-width:170px; }
    .ms-assess-item { display:flex; justify-content:space-between; gap:.6rem; font-size:.78rem; }
    .ms-assess-item span:first-child { color:var(--tt-muted); }
    .ms-assess-item strong { font-variant-numeric:tabular-nums; white-space:nowrap; }
    .ms-legend { display:flex; gap:1rem; flex-wrap:wrap; align-items:center; font-size:.76rem; color:var(--tt-muted); }
    .ms-print-title { display:none; }
    @media (max-width:767px) { .ms-stats { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media print {
        .ms-print-title { display:block; margin-bottom:1rem; }
        .ms-stats { grid-template-columns:repeat(4,minmax(0,1fr)); }
        .tt-panel { border-color:#ddd; break-inside:avoid; }
        table.ms-table thead th { position:static; }
        table.ms-table th, table.ms-table td { padding:.35rem .5rem; font-size:.75rem; }
    }
</style>

@php
    $termLabel = ucfirst($term);
    $premium = (bool) ($school->is_premium ?? false);
@endphp

<div class="container-fluid tt-wrap ms-wrap">
    @include('partials.breadcrumbs', ['crumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mark Schedule'],
    ]])

    <div class="tt-head">
        <div>
            <h1 class="tt-title">Mark Schedule</h1>
            <p class="tt-sub">{{ $termLabel }} @if($school) · {{ $school->name }} @endif</p>
        </div>
        @if($class)
            <a href="{{ route('markSchedule.pdf', array_filter(['term' => $term, 'class_id' => $class->id, 'subject_id' => $subject->id ?? null])) }}"
               class="tt-btn tt-btn-primary tt-no-print" style="text-decoration:none;">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        @endif
    </div>

    {{-- Filters --}}
    <div class="tt-panel tt-no-print">
        <div class="tt-panel-body">
            <div class="ms-filters">
                <div class="tt-field">
                    <span class="tt-label">Term</span>
                    <nav class="tt-seg" aria-label="Term">
                        @foreach($terms as $t)
                            <a href="{{ route('markSchedule.index', array_filter(['term' => $t, 'class_id' => $class->id ?? null, 'subject_id' => $subject->id ?? null])) }}"
                               class="{{ $term === $t ? 'is-active' : '' }}">{{ ucfirst($t) }}</a>
                        @endforeach
                    </nav>
                </div>
                <form method="GET" action="{{ route('markSchedule.index') }}" class="ms-filters" style="flex:2 1 420px;">
                    <input type="hidden" name="term" value="{{ $term }}">
                    <div class="tt-field">
                        <label class="tt-label" for="class_id">Class</label>
                        <select name="class_id" id="class_id" class="form-control" onchange="this.form.submit()">
                            @forelse($classes as $c)
                                <option value="{{ $c->id }}" {{ $class && $class->id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @empty
                                <option value="">No classes</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="tt-field">
                        <label class="tt-label" for="subject_id">Subject</label>
                        <select name="subject_id" id="subject_id" class="form-control" onchange="this.form.submit()">
                            <option value="">All subjects (class sheet)</option>
                            @foreach($subjects as $s)
                                <option value="{{ $s->id }}" {{ $subject && $subject->id === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button type="submit" class="tt-btn tt-btn-primary">Apply</button></noscript>
                </form>
            </div>
        </div>
    </div>

    @if(! $class)
        <div class="tt-panel">
            <div class="tt-empty">
                @if(Auth::user()->user_type === 'teacher')
                    <strong>No classes assigned to you</strong>
                    Ask the admin to link your teacher record to a class to start collecting marks.
                @else
                    <strong>No classes yet</strong>
                    Create a class and add pupils to start collecting marks.
                @endif
            </div>
        </div>
    @else
        <div class="ms-print-title">
            <strong>{{ $class->name }}</strong> — {{ $termLabel }} Mark Schedule
            @if($subject) · {{ $subject->name }} @endif
        </div>

        <div class="ms-stats tt-no-print">
            <div class="ms-stat">
                <span class="ms-stat-label">Pupils</span>
                <div class="ms-stat-value">{{ $summary['pupils'] }}</div>
            </div>
            <div class="ms-stat">
                <span class="ms-stat-label">Subjects with marks</span>
                <div class="ms-stat-value">{{ $summary['subjects'] }}</div>
            </div>
            <div class="ms-stat">
                <span class="ms-stat-label">Continuous assessments</span>
                <div class="ms-stat-value">{{ $summary['assessments'] }}</div>
            </div>
            <div class="ms-stat">
                <span class="ms-stat-label">Exam results</span>
                <div class="ms-stat-value">{{ $summary['exams'] }}</div>
            </div>
        </div>

        @if($subject)
            {{-- Subject detail: one column per assessment paper + exam components --}}
            <div class="tt-panel">
                <div class="tt-panel-head">
                    <h2 class="tt-panel-title">{{ $class->name }} · {{ $subject->name }} · {{ $termLabel }}</h2>
                    <span class="ms-legend">
                        <span>{{ $pupils->count() }} pupil{{ $pupils->count() === 1 ? '' : 's' }}</span>
                        @if($premium)<span>Showing raw mark / out of</span>@else<span>Showing percentages</span>@endif
                    </span>
                </div>
                <div class="ms-table-wrap">
                    <table class="ms-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Pupil</th>
                                @foreach($assessmentColumns as $col)
                                    <th>
                                        {{ $col['title'] }}
                                        <span class="ms-paper-meta">{{ $col['date'] ? $col['date']->format('d M Y') : '' }}</span>
                                    </th>
                                @endforeach
                                <th class="ms-num">CA Avg</th>
                                <th class="ms-num">Mid-Term</th>
                                <th class="ms-num">End-Term</th>
                                <th class="ms-num">Average</th>
                                <th class="ms-num">Grade</th>
                                <th>Remark</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pupils as $index => $pupil)
                                @php $row = $detail[$pupil->id] ?? ['cells' => [], 'stat' => []]; $stat = $row['stat']; @endphp
                                <tr>
                                    <td class="ms-num">{{ $index + 1 }}</td>
                                    <td class="ms-name">{{ $pupil->last_name }}, {{ $pupil->first_name }}</td>
                                    @foreach($assessmentColumns as $col)
                                        @php $assessment = $row['cells'][$col['key']] ?? null; @endphp
                                        <td class="ms-num">
                                            @if($assessment)
                                                @php
                                                    $pct = \App\Support\MarkCalculator::assessmentPercentage($assessment);
                                                @endphp
                                                @if($premium && $assessment->raw_mark !== null)
                                                    <span class="ms-mark">
                                                        <strong>{{ rtrim(rtrim(number_format((float) $assessment->raw_mark, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $assessment->max_mark, 2), '0'), '.') }}</strong>
                                                        <small>{{ $pct !== null ? number_format($pct, 1) . '%' : '' }}</small>
                                                    </span>
                                                @else
                                                    <span class="ms-mark"><strong>{{ $pct !== null ? number_format($pct, 1) . '%' : '—' }}</strong></span>
                                                @endif
                                            @else
                                                <span class="ms-missing">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="ms-num">{{ $stat['ca'] !== null ? number_format($stat['ca'], 1) . '%' : '—' }}</td>
                                    <td class="ms-num">{{ $stat['mid'] !== null ? number_format($stat['mid'], 1) . '%' : '—' }}</td>
                                    <td class="ms-num">{{ $stat['end'] !== null ? number_format($stat['end'], 1) . '%' : '—' }}</td>
                                    <td class="ms-num ms-total">{{ $stat['avg'] !== null ? number_format($stat['avg'], 1) . '%' : '—' }}</td>
                                    <td class="ms-num">
                                        <span class="ms-grade ms-grade-{{ $stat['grade'] === '-' ? 'none' : strtolower($stat['grade']) }}">{{ $stat['grade'] }}</span>
                                    </td>
                                    <td>{{ $stat['remark'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ 9 + $assessmentColumns->count() }}"><div class="tt-empty"><strong>No pupils in this class</strong></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($pupils->isNotEmpty() && $assessmentColumns->isEmpty())
                    <div class="tt-panel-body" style="border-top:1px solid var(--tt-line);">
                        <span class="text-muted" style="font-size:.82rem;">No continuous assessments recorded for this subject yet — exam marks will still appear here.</span>
                    </div>
                @endif
            </div>
        @else
            {{-- Class collection sheet: pupils x subjects --}}
            <div class="tt-panel">
                <div class="tt-panel-head">
                    <h2 class="tt-panel-title">{{ $class->name }} · {{ $termLabel }} mark collection sheet</h2>
                    <span class="ms-legend">
                        <span>{{ $pupils->count() }} pupil{{ $pupils->count() === 1 ? '' : 's' }}</span>
                        <span>Cell = continuous assessment + exam average</span>
                    </span>
                </div>
                <div class="ms-table-wrap">
                    <table class="ms-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Pupil</th>
                                @foreach($subjects as $subj)
                                    <th class="ms-num">{{ $subj->name }}</th>
                                @endforeach
                                <th class="ms-num">Average</th>
                                <th class="ms-num">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pupils as $index => $pupil)
                                @php $row = $matrix[$pupil->id] ?? ['subjects' => [], 'average' => null, 'grade' => '-']; @endphp
                                <tr>
                                    <td class="ms-num">{{ $index + 1 }}</td>
                                    <td class="ms-name">{{ $pupil->last_name }}, {{ $pupil->first_name }}</td>
                                    @foreach($subjects as $subj)
                                        @php $stat = $row['subjects'][$subj->id] ?? null; @endphp
                                        <td class="ms-num">
                                            @if($stat && $stat['avg'] !== null)
                                                <span class="ms-mark">
                                                    <strong>{{ number_format($stat['avg'], 1) }}%</strong>
                                                    <small>{{ $stat['grade'] }}</small>
                                                </span>
                                            @else
                                                <span class="ms-missing">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="ms-num ms-total">{{ $row['average'] !== null ? number_format($row['average'], 1) . '%' : '—' }}</td>
                                    <td class="ms-num">
                                        <span class="ms-grade ms-grade-{{ $row['grade'] === '-' ? 'none' : strtolower($row['grade']) }}">{{ $row['grade'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ 4 + $subjects->count() }}"><div class="tt-empty"><strong>No pupils in this class</strong></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($pupils->isNotEmpty() && $subjects->isEmpty())
                    <div class="tt-panel-body" style="border-top:1px solid var(--tt-line);">
                        <span class="text-muted" style="font-size:.82rem;">No subjects have been recorded for this class yet. Add marks for a pupil and the subject will appear as a column.</span>
                    </div>
                @elseif($pupils->isNotEmpty() && $summary['assessments'] === 0 && $summary['exams'] === 0)
                    <div class="tt-panel-body" style="border-top:1px solid var(--tt-line);">
                        <span class="text-muted" style="font-size:.82rem;">No marks have been collected for {{ $termLabel }} yet. They will appear here as continuous assessments and exam results are entered.</span>
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
