@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('error') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-clipboard-check"></i> {{ $class->name }} — {{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.attendance.pdf', ['class' => $class->id, 'date' => $date]) }}"
                   class="btn btn-sm btn-outline-secondary"><i class="fas fa-print"></i> Print / PDF</a>
                <a href="{{ route('admin.attendance.index', ['date' => $date]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.attendance.show', $class->id) }}" class="form-inline mb-3">
                <label for="date" class="mr-2">Date</label>
                <input type="date" name="date" id="date" class="form-control mr-2"
                       value="{{ $date }}" max="{{ now()->toDateString() }}" required>
                <button type="submit" class="btn btn-outline-primary">Open</button>
                <span class="ml-3 text-muted">
                    Class Teacher:
                    <strong>{{ $teacher ? ($teacher->first_name . ' ' . $teacher->last_name) : 'N/A' }}</strong>
                </span>
            </form>

            @php
                $presentCount = count(array_filter($existing, fn ($s) => $s === 'present'));
                $absentCount = count(array_filter($existing, fn ($s) => $s === 'absent'));
                $sickCount = count(array_filter($existing, fn ($s) => $s === 'sick'));
                $excusedCount = count(array_filter($existing, fn ($s) => $s === 'excused'));
            @endphp

            @if (empty($existing))
                <div class="alert alert-warning">No register was taken for this date.</div>
            @else
                <div class="alert alert-info">
                    Recorded {{ count($existing) }} of {{ $pupils->count() }} pupils —
                    <strong class="text-success">{{ $presentCount }} present</strong>,
                    <strong class="text-danger">{{ $absentCount }} absent</strong>,
                    <strong class="text-warning">{{ $sickCount }} sick</strong>,
                    <strong class="text-info">{{ $excusedCount }} with permission</strong>.
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Pupil</th>
                            <th style="width: 170px;">Status</th>
                            <th>Note</th>
                            <th style="width: 100px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pupils as $i => $pupil)
                            @php $status = $existing[$pupil->id] ?? null; @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $pupil->first_name }} {{ $pupil->last_name }}</strong>
                                    @if ($pupil->middle_name)
                                        <span class="text-muted">({{ $pupil->middle_name }})</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($status)
                                        <span class="badge badge-{{ \App\Models\Attendance::badge($status) }}">
                                            {{ \App\Models\Attendance::label($status) }}
                                        </span>
                                    @else
                                        <span class="badge badge-secondary">Not recorded</span>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">{{ $notes[$pupil->id] ?? '—' }}</small>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.attendance.pupil', ['pupil' => $pupil->id]) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Term attendance sheet">
                                        <i class="fas fa-id-card"></i> Term
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
