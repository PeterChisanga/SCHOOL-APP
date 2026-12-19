@extends('layouts.app')

@section('content')
@php
    $isAdmin = $isAdmin ?? false;
    $sheetRoute  = $isAdmin ? 'admin.attendance.pupil' : 'attendance.pupil';
    $pdfRoute    = $isAdmin ? 'admin.attendance.pupil.pdf' : 'attendance.pupil.pdf';
    $grouped     = collect($days)->groupBy(fn ($d) => \Carbon\Carbon::parse($d['date'])->format('F Y'));
@endphp

<div class="container-fluid">
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('error') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-id-card"></i> Attendance Sheet —
                {{ $pupil->first_name }} {{ $pupil->last_name }}
                @if ($class)
                    <small class="text-muted">({{ $class->name }})</small>
                @endif
            </h3>
            <div class="card-tools mt-2 mt-sm-0">
                <a href="{{ route($pdfRoute, ['pupil' => $pupil->id, 'year' => $selector['year'], 'term' => $selector['selected']]) }}"
                   class="btn btn-sm btn-outline-secondary"><i class="fas fa-print"></i> Print / PDF</a>
                <a href="{{ $isAdmin ? route('admin.attendance.show', ['class' => $pupil->class_id]) : route('attendance.stats') }}"
                   class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route($sheetRoute, ['pupil' => $pupil->id]) }}" class="form-inline mb-3">
                <div class="form-group mr-3 mb-2">
                    <label for="year" class="mr-2">Year</label>
                    <select name="year" id="year" class="form-control">
                        @foreach ($selector['years'] as $year)
                            <option value="{{ $year }}" @if ($year === $selector['year']) selected @endif>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mr-3 mb-2">
                    <label for="term" class="mr-2">Term</label>
                    <select name="term" id="term" class="form-control">
                        @foreach ($selector['terms'] as $term)
                            <option value="{{ $term->term }}" @if ($term->term === $selector['selected']) selected @endif>
                                {{ $term->label() }} ({{ $term->starts_on->format('j M') }} – {{ $term->ends_on->format('j M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-search"></i> Show sheet</button>
            </form>

            <div class="row">
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-success">
                        <div class="inner"><h3>{{ $counts['present'] }}</h3><p>Present</p></div>
                    </div>
                </div>
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-danger">
                        <div class="inner"><h3>{{ $counts['absent'] }}</h3><p>Absent</p></div>
                    </div>
                </div>
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-warning">
                        <div class="inner"><h3>{{ $counts['sick'] }}</h3><p>Sick</p></div>
                    </div>
                </div>
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-info">
                        <div class="inner"><h3>{{ $counts['excused'] }}</h3><p>Permission</p></div>
                    </div>
                </div>
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-secondary">
                        <div class="inner"><h3>{{ $recorded }}/{{ $schoolDays }}</h3><p>Days recorded</p></div>
                    </div>
                </div>
                <div class="col-lg-2 col-4">
                    <div class="small-box bg-primary">
                        <div class="inner"><h3>{{ $rate !== null ? $rate . '%' : '—' }}</h3><p>Attendance rate</p></div>
                    </div>
                </div>
            </div>

            <div class="mt-2 mb-3">
                <strong>{{ $selector['term']->label() }}:</strong>
                {{ $selector['term']->starts_on->format('l, j F Y') }} to
                {{ $selector['term']->ends_on->format('l, j F Y') }} —
                {{ $schoolDays }} school days
                @if ($pupil->admission_date && $pupil->admission_date->gt($selector['term']->starts_on))
                    <span class="text-muted">(pupil admitted {{ $pupil->admission_date->format('j M Y') }})</span>
                @endif
            </div>

            @forelse ($grouped as $month => $monthDays)
                <h5 class="mt-3">{{ $month }}</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 140px;">Date</th>
                                <th style="width: 120px;">Day</th>
                                <th style="width: 190px;">Status</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($monthDays as $day)
                                @php $carbon = \Carbon\Carbon::parse($day['date']); @endphp
                                <tr @if (!$day['status']) class="text-muted" @endif>
                                    <td>{{ $carbon->format('j F Y') }}</td>
                                    <td>{{ $carbon->format('l') }}</td>
                                    <td>
                                        @if ($day['status'])
                                            <span class="badge badge-{{ \App\Models\Attendance::badge($day['status']) }}">
                                                {{ \App\Models\Attendance::label($day['status']) }}
                                            </span>
                                        @else
                                            <span class="text-muted">Not recorded</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $day['note'] ?? '' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="alert alert-info mb-0">This term has no school days configured.</div>
            @endforelse

            @if (!empty($days))
                <small class="text-muted d-block mt-3">
                    Only days with a saved register count toward the attendance rate;
                    "Absent", "Sick" and "Absent with permission" are all absences.
                    Weekends are excluded.
                </small>
            @endif
        </div>
    </div>
</div>
@endsection
