<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }} — {{ $subtitle }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .letterhead { text-align: center; padding-bottom: 6px; border-bottom: 2px solid #222; }
        .letterhead img { display: block; margin: 0 auto 4px; max-height: 64px; max-width: 64px; }
        .letterhead h1 { font-size: 17px; margin: 0; letter-spacing: .3px; }
        .letterhead .motto { font-size: 10px; font-style: italic; color: #444; margin: 2px 0 0; }
        .letterhead .contact { font-size: 9.5px; color: #444; margin: 2px 0 0; }
        .doc-title { text-align: center; margin: 9px 0 6px; }
        .doc-title h2 { font-size: 13px; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
        .doc-title .meta { font-size: 10px; color: #444; margin-top: 2px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.grid th, table.grid td { border: 1px solid #666; padding: 5px 6px; vertical-align: middle; }
        table.grid th { background: #f0f0f0; font-size: 9.5px; text-transform: uppercase; letter-spacing: .4px; text-align: left; }
        table.grid td { font-size: 10.5px; }
        .date-row td { background: #fafafa; font-weight: bold; font-size: 10px; letter-spacing: .3px; }
        .muted { color: #555; }
        .narrow { width: 82px; white-space: nowrap; }
        .center { text-align: center; }
        .footer { margin-top: 8px; font-size: 9px; color: #555; display: flex; justify-content: space-between; }
        .empty { text-align: center; padding: 24px; color: #555; }
    </style>
</head>
<body>
    <div class="letterhead">
        @if(!empty($logoPath) && file_exists($logoPath))
            <img src="{{ $logoPath }}" alt="">
        @endif
        @if($school)
            <h1>{{ $school->name }}</h1>
            @if($school->motto)<p class="motto">{{ $school->motto }}</p>@endif
            @if($school->address || $school->phone || $school->email)
                <p class="contact">
                    {{ $school->address }}@if($school->phone) · {{ $school->phone }}@endif @if($school->email) · {{ $school->email }}@endif
                </p>
            @endif
        @endif
    </div>

    <div class="doc-title">
        <h2>{{ $heading }}</h2>
        <div class="meta">{{ $subtitle }}</div>
    </div>

    @if($entries->isEmpty())
        <div class="empty">No {{ strtolower($kindLabel) }} sittings have been scheduled for {{ $term }}.</div>
    @else
        <table class="grid">
            <thead>
                <tr>
                    <th class="narrow">Date</th>
                    <th class="narrow">Start</th>
                    <th class="narrow">End</th>
                    <th>Subject</th>
                    <th>Venue</th>
                    <th>Invigilator</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entries->groupBy(fn ($entry) => $entry->assessment_date->toDateString()) as $date => $dayEntries)
                    <tr class="date-row">
                        <td colspan="6">{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</td>
                    </tr>
                    @foreach($dayEntries as $entry)
                        <tr>
                            <td class="narrow">{{ $entry->assessment_date->format('d/m/Y') }}</td>
                            <td class="narrow">{{ $entry->startLabel() }}</td>
                            <td class="narrow">{{ $entry->endLabel() }}</td>
                            <td>{{ optional($entry->subject)->name ?? '—' }}</td>
                            <td>{{ $entry->venue ?? '—' }}</td>
                            <td>{{ optional($entry->teacher)->first_name ? optional($entry->teacher)->first_name . ' ' . optional($entry->teacher)->last_name : '—' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <span>{{ $heading }} · {{ $subtitle }}</span>
        <span>Generated {{ now()->format('d M Y H:i') }}</span>
    </div>
</body>
</html>
