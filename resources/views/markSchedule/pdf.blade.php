<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Mark Schedule - {{ $class->name }} - {{ ucfirst($term) }}</title>
    <style>
        @page { margin: 14mm 10mm; }
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; }
        .center-text { text-align: center; }
        h1, h2, h3, h4, p { margin: 0; }
        .school-logo { display: block; margin: 0 auto 4px; width: 82px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #999; padding: 4px 5px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; font-size: 10px; font-weight: bold; }
        td { font-size: 10px; }
        .name-col { text-align: left; font-weight: bold; min-width: 110px; }
        .num-col { white-space: nowrap; }
        .ca-group-header { background-color: #ddeeff; }
        .exam-group-header { background-color: #fff3cc; }
        .final-col { background-color: #e8f5e9; font-weight: bold; }
        .paper-date { display: block; font-weight: normal; font-size: 8px; color: #555; }
        .muted { color: #777; }
        .pupil-info { margin-top: 12px; margin-bottom: 6px; font-size: 11px; }
        .section-title { margin-top: 14px; margin-bottom: 4px; font-weight: bold; font-size: 11px; }
        .grade-key table { width: 55%; margin: 6px auto 0; }
        .grade-key th, .grade-key td { font-size: 9px; padding: 3px 5px; }
        .signature-line { margin-top: 16px; font-size: 10px; }
        .note { font-size: 9px; color: #555; margin-top: 5px; text-align: left; }
    </style>
</head>
<body>

    @php $premium = (bool) ($school->is_premium ?? false); @endphp

    {{-- School Header (same as results report) --}}
    <div class="center-text">
        @if($school && $school->photo)
            <img src="{{ public_path('storage/' . $school->photo) }}" alt="School Logo" class="school-logo">
        @endif
        <h1>{{ $school->name ?? '' }}</h1>
        @if($school && $school->motto)
            <p><strong>Motto:</strong> {{ $school->motto }}</p>
        @endif
        @if($school && $school->address)
            <p>{{ $school->address }}</p>
        @endif
        @if($school && ($school->phone || $school->email))
            <p>
                @if($school->phone)<strong>Contact:</strong> {{ $school->phone }}@endif
                @if($school->phone && $school->email) &nbsp;|&nbsp; @endif
                @if($school->email)<strong>Email:</strong> {{ $school->email }}@endif
            </p>
        @endif
    </div>

    {{-- Report Title --}}
    <div class="center-text" style="margin-top: 12px;">
        <h2>MARK SCHEDULE</h2>
        <h3>{{ $class->name }}@if($subject) — {{ $subject->name }}@endif</h3>
    </div>

    <p class="pupil-info">
        <strong>Class:</strong> {{ $class->name }} &nbsp;|&nbsp;
        <strong>Term:</strong> {{ ucfirst($term) }}
        @if($school) &nbsp;|&nbsp; <strong>School:</strong> {{ $school->name }} @endif
        @if($subject) &nbsp;|&nbsp; <strong>Subject:</strong> {{ $subject->name }} @endif
        &nbsp;|&nbsp; <strong>Pupils:</strong> {{ $pupils->count() }}
    </p>

    @if($subject)
        {{-- Subject detail: one column per assessment paper + exam components --}}
        @if($pupils->isEmpty())
            <p>No pupils in this class.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width:26px;">#</th>
                        <th rowspan="2" class="name-col">Pupil</th>
                        @if($assessmentColumns->count())
                            <th colspan="{{ $assessmentColumns->count() }}" class="ca-group-header">
                                Continuous Assessment
                            </th>
                        @endif
                        <th rowspan="2" class="ca-group-header">Total CA<br>avg</th>
                        <th rowspan="2" class="exam-group-header">Mid-Term</th>
                        <th rowspan="2" class="exam-group-header">End of Term</th>
                        <th rowspan="2" class="final-col">Average</th>
                        <th rowspan="2" class="final-col">Grade</th>
                        <th rowspan="2">Remark</th>
                    </tr>
                    @if($assessmentColumns->count())
                        <tr>
                            @foreach($assessmentColumns as $col)
                                <th class="ca-group-header">
                                    {{ $col['title'] }}
                                    @if($col['date'])
                                        <span class="paper-date">{{ $col['date']->format('d M Y') }}</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @foreach($pupils as $index => $pupil)
                        @php
                            $row = $detail[$pupil->id] ?? ['cells' => [], 'exam' => null, 'stat' => []];
                            $stat = $row['stat'];
                            $exam = $row['exam'] ?? null;
                            $num = fn ($v) => $v !== null ? rtrim(rtrim(number_format((float) $v, 2), '0'), '.') : '';
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="name-col">{{ $pupil->last_name }}, {{ $pupil->first_name }}</td>
                            @foreach($assessmentColumns as $col)
                                @php $assessment = $row['cells'][$col['key']] ?? null; @endphp
                                <td class="num-col">
                                    @if($assessment)
                                        @php $pct = \App\Support\MarkCalculator::assessmentPercentage($assessment); @endphp
                                        @if($premium && $assessment->raw_mark !== null)
                                            {{ $num($assessment->raw_mark) }}/{{ $num($assessment->max_mark) }}
                                            <span class="muted">({{ $pct !== null ? number_format($pct, 1) . '%' : '—' }})</span>
                                        @else
                                            {{ $pct !== null ? number_format($pct, 1) . '%' : '—' }}
                                        @endif
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="num-col">{{ $stat['ca'] !== null ? number_format($stat['ca'], 1) . '%' : '—' }}</td>
                            <td class="num-col">
                                @if($stat['mid'] !== null)
                                    @if($premium && $exam && $exam->mid_term_raw !== null)
                                        {{ $num($exam->mid_term_raw) }}/{{ $num($exam->mid_term_max ?? 100) }}
                                        <span class="muted">({{ number_format($stat['mid'], 1) }}%)</span>
                                    @else
                                        {{ number_format($stat['mid'], 1) }}%
                                    @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="num-col">
                                @if($stat['end'] !== null)
                                    @if($premium && $exam && $exam->end_term_raw !== null)
                                        {{ $num($exam->end_term_raw) }}/{{ $num($exam->end_term_max ?? 100) }}
                                        <span class="muted">({{ number_format($stat['end'], 1) }}%)</span>
                                    @else
                                        {{ number_format($stat['end'], 1) }}%
                                    @endif
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="num-col final-col">{{ $stat['avg'] !== null ? number_format($stat['avg'], 1) . '%' : '—' }}</td>
                            <td class="final-col">{{ $stat['grade'] }}</td>
                            <td>{{ $stat['remark'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="note">* Average = average of the continuous assessment average and exam average (subjects with marks only).</p>
        @endif
    @else
        {{-- Class mark collection sheet: pupils x class subjects --}}
        @if($pupils->isEmpty())
            <p>No pupils in this class.</p>
        @elseif($subjects->isEmpty())
            <p>No subjects have been recorded for this class yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width:26px;">#</th>
                        <th class="name-col">Pupil</th>
                        <th colspan="{{ $subjects->count() }}" class="ca-group-header">Subjects</th>
                        <th class="final-col">Average</th>
                        <th class="final-col">Grade</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th></th>
                        @foreach($subjects as $subj)
                            <th>{{ $subj->name }}</th>
                        @endforeach
                        <th class="final-col"></th>
                        <th class="final-col"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pupils as $index => $pupil)
                        @php $row = $matrix[$pupil->id] ?? ['subjects' => [], 'average' => null, 'grade' => '-']; @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="name-col">{{ $pupil->last_name }}, {{ $pupil->first_name }}</td>
                            @foreach($subjects as $subj)
                                @php $stat = $row['subjects'][$subj->id] ?? null; @endphp
                                <td class="num-col">
                                    @if($stat && $stat['avg'] !== null)
                                        {{ number_format($stat['avg'], 1) }}%
                                        <span class="muted">({{ $stat['grade'] }})</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="num-col final-col">{{ $row['average'] !== null ? number_format($row['average'], 1) . '%' : '—' }}</td>
                            <td class="final-col">{{ $row['grade'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="note">* Each cell = average of the pupil's continuous assessment average and exam average for the subject. Average = mean across subjects with marks.</p>
        @endif
    @endif

    {{-- Grade Key (same as results report) --}}
    <div class="grade-key">
        <p class="section-title">Grade Key</p>
        <table>
            <thead>
                <tr>
                    <th>Final Mark (%)</th>
                    <th>Grade</th>
                    <th>Remark</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>75 and above</td><td>A</td><td>Excellent</td></tr>
                <tr><td>60 – 74</td><td>B</td><td>Very Good</td></tr>
                <tr><td>50 – 59</td><td>C</td><td>Good</td></tr>
                <tr><td>45 – 49</td><td>D</td><td>Satisfactory</td></tr>
                <tr><td>40 – 44</td><td>E</td><td>Pass</td></tr>
                <tr><td>Below 40</td><td>F</td><td>Fail</td></tr>
            </tbody>
        </table>
    </div>

    {{-- Signature Lines (same as results report) --}}
    <p class="signature-line">
        Class Teacher's Comment: ........................................................................
        Signature: ..................
    </p>
    <br>
    <p class="signature-line">
        Head Teacher's Comment: .........................................................................
        Signature: ..................
    </p>

</body>
</html>
