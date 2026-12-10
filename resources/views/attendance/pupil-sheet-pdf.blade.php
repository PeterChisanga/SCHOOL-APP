<!DOCTYPE html>
<html>
<head>
    <title>Pupil Attendance Sheet</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        h1, h2, h3, p { margin: 0; }
        .center-text { text-align: center; }
        .school-logo { display: block; margin: 0 auto; width: 90px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #444; padding: 5px 6px; text-align: left; }
        th { background-color: #f2f2f2; }
        .meta td { border: none; padding: 3px 0; }
        .status-present { color: #1a7a4a; font-weight: bold; }
        .status-absent { color: #b91c1c; font-weight: bold; }
        .status-sick { color: #b45309; font-weight: bold; }
        .status-excused { color: #1d4ed8; font-weight: bold; }
        .summary td { border: 1px solid #444; text-align: center; }
        .footer { margin-top: 36px; }
        .footer td { border: none; padding-top: 28px; }
        .sign-line { border-top: 1px solid #444; padding-top: 4px; }
        .month { background: #eef2f7; font-weight: bold; }
    </style>
</head>
<body>

    <div class="center-text">
        @if($school && $school->photo)
            <img src="{{ public_path('storage/' . $school->photo) }}" alt="School Logo" class="school-logo">
        @endif
    </div>

    <div class="center-text">
        <h1>{{ $school->name ?? 'School' }}</h1>
        @if($school && $school->motto)
            <p><strong>Motto:</strong> {{ $school->motto }}</p>
        @endif
        @if($school && $school->address)
            <p>{{ $school->address }}</p>
        @endif
        @if($school)
            <p>
                @if($school->phone)<strong>Phone:</strong> {{ $school->phone }}@endif
                @if($school->phone && $school->email) | @endif
                @if($school->email)<strong>Email:</strong> {{ $school->email }}@endif
            </p>
        @endif
    </div>

    <div class="center-text" style="margin-top: 22px;">
        <h2>Pupil Attendance Sheet — {{ $selector['term']->label() }}</h2>
        <p>{{ $selector['term']->starts_on->format('j F Y') }} — {{ $selector['term']->ends_on->format('j F Y') }}</p>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Pupil:</strong> {{ $pupil->first_name }} {{ $pupil->middle_name }} {{ $pupil->last_name }}</td>
            <td style="text-align: right;"><strong>Class:</strong> {{ $class->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Admission No:</strong> {{ $pupil->admission_number ?? 'N/A' }}</td>
            <td style="text-align: right;"><strong>School days in term:</strong> {{ $schoolDays }}</td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <th>Present</th>
            <th>Absent</th>
            <th>Sick</th>
            <th>Absent with permission</th>
            <th>Days recorded</th>
            <th>Attendance rate</th>
        </tr>
        <tr>
            <td>{{ $counts['present'] }}</td>
            <td>{{ $counts['absent'] }}</td>
            <td>{{ $counts['sick'] }}</td>
            <td>{{ $counts['excused'] }}</td>
            <td>{{ $recorded }} of {{ $schoolDays }}</td>
            <td>{{ $rate !== null ? $rate . '%' : '—' }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 110px;">Date</th>
                <th style="width: 90px;">Day</th>
                <th style="width: 140px;">Status</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            @php $month = null; @endphp
            @foreach ($days as $day)
                @php
                    $carbon = \Carbon\Carbon::parse($day['date']);
                    $label = $carbon->format('F Y');
                @endphp
                @if ($label !== $month)
                    @php $month = $label; @endphp
                    <tr><td colspan="4" class="month">{{ $month }}</td></tr>
                @endif
                <tr>
                    <td>{{ $carbon->format('j M Y') }}</td>
                    <td>{{ $carbon->format('l') }}</td>
                    <td>
                        @if ($day['status'] === 'present')
                            <span class="status-present">Present</span>
                        @elseif ($day['status'] === 'absent')
                            <span class="status-absent">Absent</span>
                        @elseif ($day['status'] === 'sick')
                            <span class="status-sick">Sick</span>
                        @elseif ($day['status'] === 'excused')
                            <span class="status-excused">Absent (permission)</span>
                        @else
                            &mdash;
                        @endif
                    </td>
                    <td>{{ $day['note'] ?: '' }}</td>
                </tr>
            @endforeach
            @if (empty($days))
                <tr><td colspan="4" class="center-text">No school days in this term.</td></tr>
            @endif
        </tbody>
    </table>

    <table class="footer">
        <tr>
            <td style="width: 60%;">
                <div class="sign-line">Class Teacher's Signature</div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div class="sign-line">Head Teacher's Signature</div>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: right; padding-top: 18px; color: #666;">
                Generated {{ now()->format('j F Y, H:i') }}
            </td>
        </tr>
    </table>

</body>
</html>
