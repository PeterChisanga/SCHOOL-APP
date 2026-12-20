@extends('layouts.platform')

@section('title', 'Overview')
@section('heading', 'Platform overview')

@section('content')
  {{-- Schools and plans --}}
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3>{{ number_format($stats['schools']) }}</h3>
          <p>Schools <span class="stat-sub">· {{ $stats['new_this_month'] }} new this month</span></p>
        </div>
        <div class="icon"><i class="fas fa-school"></i></div>
        <a href="{{ route('platform.schools.index') }}" class="small-box-footer">All schools <i class="fas fa-arrow-circle-right"></i></a>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3>{{ number_format($stats['premium']) }}</h3>
          <p>Premium <span class="stat-sub">· {{ $stats['free'] }} free</span></p>
        </div>
        <div class="icon"><i class="fas fa-crown"></i></div>
        <a href="{{ route('platform.schools.index', ['plan' => 'premium']) }}" class="small-box-footer">View premium <i class="fas fa-arrow-circle-right"></i></a>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3>{{ number_format($stats['expiring_soon']) }}</h3>
          <p>Expiring in {{ $expiringDays }} days</p>
        </div>
        <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        <a href="#expiring" class="small-box-footer">See list <i class="fas fa-arrow-circle-down"></i></a>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3>{{ number_format($stats['expired']) }}</h3>
          <p>Premium expired</p>
        </div>
        <div class="icon"><i class="fas fa-calendar-times"></i></div>
        <a href="{{ route('platform.schools.index', ['plan' => 'expired']) }}" class="small-box-footer">View expired <i class="fas fa-arrow-circle-right"></i></a>
      </div>
    </div>
  </div>

  {{-- People and money across all schools --}}
  <div class="row">
    <div class="col-md col-sm-6">
      <div class="info-box">
        <span class="info-box-icon bg-primary"><i class="fas fa-user-graduate"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Pupils</span>
          <span class="info-box-number">{{ number_format($stats['pupils']) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md col-sm-6">
      <div class="info-box">
        <span class="info-box-icon bg-teal"><i class="fas fa-chalkboard-teacher"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Teachers</span>
          <span class="info-box-number">{{ number_format($stats['teachers']) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md col-sm-6">
      <div class="info-box">
        <span class="info-box-icon bg-indigo"><i class="fas fa-users"></i></span>
        <div class="info-box-content">
          <span class="info-box-text">Parents</span>
          <span class="info-box-number">{{ number_format($stats['parents']) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md col-sm-6">
      <div class="info-box">
        <span class="info-box-icon bg-success"><i class="fas fa-coins"></i></span>
        <div class="info-box-content">
          <span class="info-box-text" title="Sum of fees marked paid in every school">Fees collected</span>
          <span class="info-box-number">K{{ number_format($stats['fees_collected'], 2) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md col-sm-6">
      <div class="info-box">
        <span class="info-box-icon bg-orange"><i class="fas fa-file-invoice"></i></span>
        <div class="info-box-content">
          <span class="info-box-text" title="Bank transfers parents reported that the school hasn't approved yet">Awaiting school approval</span>
          <span class="info-box-number">{{ number_format($stats['pending_manual']) }}</span>
        </div>
      </div>
    </div>
    <div class="col-md col-sm-6">
      <a href="{{ route('platform.payouts.index') }}" class="info-box text-dark" title="Lenco payments received that haven't been sent on to the school yet">
        <span class="info-box-icon bg-danger"><i class="fas fa-hand-holding-usd"></i></span>
        <span class="info-box-content">
          <span class="info-box-text">Lenco: still to send</span>
          <span class="info-box-number">K{{ number_format($stats['lenco_owed'], 2) }}</span>
        </span>
      </a>
    </div>
    <div class="col-md col-sm-6">
      <a href="{{ route('platform.payouts.index') }}" class="info-box text-dark" title="4% service charge parents paid on top of Lenco fee payments; kept by the platform">
        <span class="info-box-icon bg-warning"><i class="fas fa-percent"></i></span>
        <span class="info-box-content">
          <span class="info-box-text">4% service charge</span>
          <span class="info-box-number">K{{ number_format($stats['lenco_service_charges'], 2) }}</span>
        </span>
      </a>
    </div>
  </div>

  <div class="row">
    {{-- Newest schools --}}
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-seedling mr-1"></i> Recently joined</h3></div>
        <div class="card-body p-0">
          <table class="table table-sm table-hover mb-0">
            <thead><tr><th>School</th><th>Owner</th><th class="text-right">Pupils</th><th>Joined</th></tr></thead>
            <tbody>
              @forelse ($recentSchools as $school)
                <tr>
                  <td><a href="{{ route('platform.schools.show', $school) }}">{{ $school->name }}</a></td>
                  <td>
                    {{ optional($school->owner)->first_name }} {{ optional($school->owner)->last_name }}
                    <div class="small text-muted">{{ optional($school->owner)->phone_number }}</div>
                  </td>
                  <td class="text-right">{{ number_format($school->pupils_count) }}</td>
                  <td class="text-nowrap">{{ optional($school->created_at)->format('d M Y') }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No schools yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- Premium running out soon --}}
    <div class="col-lg-6" id="expiring">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-hourglass-half mr-1"></i> Premium ending in the next {{ $expiringDays }} days</h3></div>
        <div class="card-body p-0">
          <table class="table table-sm table-hover mb-0">
            <thead><tr><th>School</th><th>Contact</th><th>Ends</th></tr></thead>
            <tbody>
              @forelse ($expiringSchools as $school)
                <tr>
                  <td><a href="{{ route('platform.schools.show', $school) }}">{{ $school->name }}</a></td>
                  <td>{{ $school->phone ?: optional($school->owner)->phone_number }}</td>
                  <td class="text-nowrap">
                    {{ $school->subscription_expires_at->format('d M Y') }}
                    <div class="small text-muted">{{ $school->subscription_expires_at->diffForHumans() }}</div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center text-muted py-3">None in the next {{ $expiringDays }} days.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
