@extends('layouts.app')

@section('content')
@include('timetable._styles')
@php
    $kind = $kind ?? 'lesson';
    $label = $kind === 'lesson' ? 'Lesson timetables' : (\App\Models\AssessmentTimetableEntry::kindLabel($kind) . ' timetables');
@endphp
<div class="container-fluid tt-wrap">
    @include('partials.breadcrumbs', ['crumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Timetable', 'url' => Auth::user()->user_type === 'admin' ? route('timetable.index', ['term' => $term, 'kind' => $kind]) : null],
        ['label' => $label],
    ]])
    <div class="tt-head">
        <div>
            <h1 class="tt-title">Class timetables</h1>
            <p class="tt-sub">{{ $label }} @if($term) · {{ $term }} @endif</p>
        </div>
        @if(Auth::user()->user_type === 'admin')
            <a href="{{ route('timetable.index', ['term' => $term, 'kind' => $kind]) }}" class="tt-btn tt-btn-primary tt-btn-sm">Manage timetable</a>
        @endif
    </div>

    <nav class="tt-seg" aria-label="Timetable type">
        <a href="{{ route('timetable.classes', ['term' => $term, 'kind' => 'lesson']) }}"
           class="{{ $kind === 'lesson' ? 'is-active' : '' }}">Lessons</a>
        <a href="{{ route('timetable.classes', ['term' => $term, 'kind' => 'test']) }}"
           class="{{ $kind === 'test' ? 'is-active' : '' }}">Tests</a>
        <a href="{{ route('timetable.classes', ['term' => $term, 'kind' => 'exam']) }}"
           class="{{ $kind === 'exam' ? 'is-active' : '' }}">Exams</a>
    </nav>

    <div class="tt-panel">
        <div class="table-responsive">
            <table class="tt-table">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Pupils</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        <tr>
                            <td><strong>{{ $class->name }}</strong></td>
                            <td>{{ $class->pupils()->count() }}</td>
                            <td class="text-right">
                                @if($kind === 'lesson')
                                    <a href="{{ route('timetable.class.view', ['class' => $class->id, 'term' => $term]) }}"
                                       class="tt-btn tt-btn-ghost tt-btn-sm">View</a>
                                @else
                                    <a href="{{ route('timetable.assessment.view', ['class' => $class->id, 'term' => $term, 'kind' => $kind]) }}"
                                       class="tt-btn tt-btn-ghost tt-btn-sm">View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="tt-empty"><strong>No classes you can see yet</strong></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
