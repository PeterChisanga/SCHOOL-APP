{{-- Plan status pill for one school. Expects $school. --}}
@php($status = $school->planStatus())
@if ($status === 'premium')
  <span class="badge badge-success">Premium</span>
  <div class="small text-muted">
    {{ $school->subscription_expires_at ? 'until ' . $school->subscription_expires_at->format('d M Y') : 'no end date' }}
  </div>
@elseif ($status === 'expired')
  <span class="badge badge-danger">Expired</span>
  <div class="small text-muted">on {{ $school->subscription_expires_at->format('d M Y') }}</div>
@else
  <span class="badge badge-secondary">Free</span>
@endif
