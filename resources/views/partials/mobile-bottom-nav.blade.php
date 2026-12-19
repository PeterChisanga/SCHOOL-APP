{{-- Mobile Bottom Navigation Bar (Staff role-aware + Parent Portal) --}}
@php
    $user = Auth::user();
    $isParentPortal = request()->is('parent/*') || request()->is('payment');
    $activePupilId = request()->route('pupilId') ?? session('otp_pupil_id');
@endphp

@if ($user)
  <nav class="eschool-bottom-nav" aria-label="Mobile navigation">
    @if ($user->user_type === 'admin')
      <a href="{{ route('admin.dashboard') }}" class="eschool-bottom-nav__item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
        <i class="fas fa-home"></i><span>Home</span>
      </a>
      <a href="{{ route('pupils.index') }}" class="eschool-bottom-nav__item {{ request()->routeIs('pupils.*') ? 'is-active' : '' }}">
        <i class="fas fa-user-graduate"></i><span>Pupils</span>
      </a>
      <a href="{{ route('payments.index') }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('payments.*', 'admin.payment.*') ? 'is-active' : '' }}">
        <i class="fas fa-credit-card"></i><span>Fees</span>
      </a>
      <a href="{{ route('admin.attendance.index') }}" class="eschool-bottom-nav__item {{ request()->routeIs('admin.attendance.*') ? 'is-active' : '' }}">
        <i class="fas fa-clipboard-check"></i><span>Attend</span>
      </a>
      <button type="button" class="eschool-bottom-nav__item" data-widget="pushmenu" aria-label="Open menu">
        <i class="fas fa-bars"></i><span>Menu</span>
      </button>
    @elseif ($user->user_type === 'secretary')
      <a href="{{ route('secretary.dashboard') }}" class="eschool-bottom-nav__item {{ request()->routeIs('secretary.dashboard') ? 'is-active' : '' }}">
        <i class="fas fa-home"></i><span>Home</span>
      </a>
      <a href="{{ route('pupils.index') }}" class="eschool-bottom-nav__item {{ request()->routeIs('pupils.*') ? 'is-active' : '' }}">
        <i class="fas fa-user-graduate"></i><span>Pupils</span>
      </a>
      <a href="{{ route('payments.index') }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('payments.*') ? 'is-active' : '' }}">
        <i class="fas fa-credit-card"></i><span>Fees</span>
      </a>
      <a href="{{ route('expenses.index') }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('expenses.*', 'incomes.*') ? 'is-active' : '' }}">
        <i class="fas fa-wallet"></i><span>Finance</span>
      </a>
      <button type="button" class="eschool-bottom-nav__item" data-widget="pushmenu" aria-label="Open menu">
        <i class="fas fa-bars"></i><span>Menu</span>
      </button>
    @elseif ($user->user_type === 'teacher')
      <a href="{{ route('teacher.dashboard') }}" class="eschool-bottom-nav__item {{ request()->routeIs('teacher.dashboard') ? 'is-active' : '' }}">
        <i class="fas fa-home"></i><span>Home</span>
      </a>
      <a href="{{ route('attendance.index') }}" class="eschool-bottom-nav__item {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}">
        <i class="fas fa-clipboard-check"></i><span>Attend</span>
      </a>
      <a href="{{ route('timetable.mine') }}" class="eschool-bottom-nav__item {{ request()->routeIs('timetable.*') ? 'is-active' : '' }}">
        <i class="fas fa-calendar-alt"></i><span>Timetable</span>
      </a>
      <a href="{{ route('examResults.index') }}" class="eschool-bottom-nav__item {{ request()->routeIs('examResults.*') ? 'is-active' : '' }}">
        <i class="fas fa-award"></i><span>Results</span>
      </a>
      <button type="button" class="eschool-bottom-nav__item" data-widget="pushmenu" aria-label="Open menu">
        <i class="fas fa-bars"></i><span>Menu</span>
      </button>
    @endif
  </nav>
@elseif ($isParentPortal)
  <nav class="eschool-bottom-nav" aria-label="Parent mobile navigation">
    @if ($activePupilId && session('otp_verified'))
      <a href="{{ route('parent.results', $activePupilId) }}" class="eschool-bottom-nav__item {{ request()->routeIs('parent.results') ? 'is-active' : '' }}">
        <i class="fas fa-graduation-cap"></i><span>Results</span>
      </a>
      <a href="{{ route('parent.payments', $activePupilId) }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('parent.payments', 'parent.manual.*', 'parent.payment.*') ? 'is-active' : '' }}">
        <i class="fas fa-credit-card"></i><span>Fees &amp; Pay</span>
      </a>
      <a href="{{ route('parent.search.page') }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('parent.search*') ? 'is-active' : '' }}">
        <i class="fas fa-search"></i><span>Lookup</span>
      </a>
      <a href="{{ route('parent.logout') }}" data-tier="online" class="eschool-bottom-nav__item">
        <i class="fas fa-sign-out-alt"></i><span>Exit</span>
      </a>
    @else
      <a href="{{ route('app.entry') }}" class="eschool-bottom-nav__item {{ request()->routeIs('app.entry') ? 'is-active' : '' }}">
        <i class="fas fa-th-large"></i><span>Start</span>
      </a>
      <a href="{{ route('parent.search.page') }}" data-tier="online" class="eschool-bottom-nav__item {{ request()->routeIs('parent.search*', 'payment.search') ? 'is-active' : '' }}">
        <i class="fas fa-user-friends"></i><span>Parent</span>
      </a>
      <a href="{{ route('users.login') }}" data-tier="online" class="eschool-bottom-nav__item">
        <i class="fas fa-user-tie"></i><span>Staff Login</span>
      </a>
    @endif
  </nav>
@endif
