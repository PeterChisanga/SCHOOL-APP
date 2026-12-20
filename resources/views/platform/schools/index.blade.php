@extends('layouts.platform')

@section('title', 'Schools')
@section('heading', 'Schools')

@section('content')
  <div class="card">
    <div class="card-header">
      <form method="GET" action="{{ route('platform.schools.index') }}" class="form-inline flex-wrap" style="gap:.5rem;">
        <input type="search" name="q" value="{{ $search }}" class="form-control"
               style="min-width:280px;" placeholder="School, owner, phone or email">
        <select name="plan" class="form-control">
          <option value="">All plans</option>
          <option value="premium" @selected($plan === 'premium')>Premium (active)</option>
          <option value="expired" @selected($plan === 'expired')>Premium expired</option>
          <option value="free" @selected($plan === 'free')>Free</option>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i> Filter</button>
        @if ($search !== '' || $plan)
          <a href="{{ route('platform.schools.index') }}" class="btn btn-link">Clear</a>
        @endif
        <span class="ml-auto text-muted">{{ number_format($schools->total()) }} {{ \Illuminate\Support\Str::plural('school', $schools->total()) }}</span>
      </form>
    </div>

    <div class="card-body p-0 table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>School</th>
            <th>Owner</th>
            <th class="text-right">Pupils</th>
            <th class="text-right">Teachers</th>
            <th>Plan</th>
            <th>Joined</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($schools as $school)
            <tr>
              <td>
                <a href="{{ route('platform.schools.show', $school) }}" class="font-weight-bold">{{ $school->name }}</a>
                <div class="small text-muted">{{ $school->address }}</div>
              </td>
              <td>
                @if ($school->owner)
                  {{ $school->owner->first_name }} {{ $school->owner->last_name }}
                  <div class="small text-muted">{{ $school->owner->phone_number }}{{ $school->owner->email ? ' · ' . $school->owner->email : '' }}</div>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td class="text-right">{{ number_format($school->pupils_count) }}</td>
              <td class="text-right">{{ number_format($school->teachers_count) }}</td>
              <td>@include('platform.partials.plan-badge', ['school' => $school])</td>
              <td class="text-nowrap">{{ optional($school->created_at)->format('d M Y') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No schools match.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($schools->hasPages())
      <div class="card-footer">{{ $schools->links('pagination::bootstrap-4') }}</div>
    @endif
  </div>
@endsection
