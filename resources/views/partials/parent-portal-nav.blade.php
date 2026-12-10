{{-- resources/views/partials/parent-portal-nav.blade.php --}}
{{-- Include after partials.payment-theme, inside a pp-wrap. Requires $pupil in scope; $children is optional. --}}
@if(isset($children) && $children->count() > 1)
  @php $onResults = request()->routeIs('parent.results'); @endphp
  <div class="pp-children">
    <span class="pp-children-label"><i class="fas fa-users"></i> Your children</span>
    @foreach($children as $child)
      <a href="{{ $onResults ? route('parent.results', $child->id) : route('parent.payments', $child->id) }}"
         class="pp-child-chip {{ $child->id == $pupil->id ? 'active' : '' }}">
        {{ $child->first_name }} {{ $child->last_name }}
      </a>
    @endforeach
  </div>
@endif
<div class="pp-portal-nav">
  @php
    $resultsLocked = isset($outstanding)
      ? ((float) $outstanding > 0)
      : ((float) $pupil->outstandingBalance() > 0);
  @endphp
  <a href="{{ route('parent.payments', $pupil->id) }}"
     class="pp-portal-link {{ request()->routeIs('parent.payments') ? 'active' : '' }}">
    <i class="fas fa-wallet"></i> Fees &amp; Payments
  </a>
  <a href="{{ route('parent.results', $pupil->id) }}"
     class="pp-portal-link {{ request()->routeIs('parent.results') ? 'active' : '' }}"
     @if($resultsLocked) title="Locked: results are released when the fee balance is zero" @endif>
    <i class="fas fa-chart-bar"></i> Results
    @if($resultsLocked)
      <i class="fas fa-lock" aria-label="Results locked until fees are cleared"></i>
    @endif
  </a>
  @if(session('otp_verified'))
    <a href="{{ route('parent.logout') }}"
       class="pp-portal-link"
       title="Exit Parent Portal and clear offline data">
      <i class="fas fa-sign-out-alt"></i> Exit
    </a>
  @endif
</div>
