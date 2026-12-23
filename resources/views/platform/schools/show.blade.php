@extends('layouts.platform')

@section('title', $school->name)
@section('heading', $school->name)
@section('actions')
  <a href="{{ route('platform.schools.index') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> All schools</a>
@endsection

@section('content')
  {{-- Size of this tenant --}}
  <div class="row">
    @foreach ([
      ['Pupils',   $school->pupils_count,   'fa-user-graduate',     'bg-primary'],
      ['Classes',  $school->classes_count,  'fa-door-open',         'bg-info'],
      ['Teachers', $school->teachers_count, 'fa-chalkboard-teacher','bg-teal'],
      ['Parents',  $school->parents_count,  'fa-users',             'bg-indigo'],
      ['Staff accounts', $school->users_count, 'fa-id-badge',       'bg-secondary'],
    ] as [$label, $count, $icon, $color])
      <div class="col-md col-sm-6">
        <div class="info-box">
          <span class="info-box-icon {{ $color }}"><i class="fas {{ $icon }}"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">{{ $label }}</span>
            <span class="info-box-number">{{ number_format($count) }}</span>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row">
    <div class="col-lg-4">
      {{-- Profile --}}
      <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title">School profile</h3></div>
        <div class="card-body">
          @if ($school->photo)
            <div class="text-center mb-3">
              <img src="{{ asset('storage/' . $school->photo) }}" alt="" style="max-height:80px;">
            </div>
          @endif
          <dl class="mb-0">
            <dt>Motto</dt><dd>{{ $school->motto ?: '—' }}</dd>
            <dt>Address</dt><dd>{{ $school->address ?: '—' }}</dd>
            <dt>Phone</dt><dd>{{ $school->phone ?: '—' }}</dd>
            <dt>Email</dt><dd>{{ $school->email ?: '—' }}</dd>
            <dt>Owner</dt>
            <dd>
              @if ($school->owner)
                {{ $school->owner->first_name }} {{ $school->owner->last_name }}<br>
                <span class="text-muted">{{ $school->owner->phone_number }}{{ $school->owner->email ? ' · ' . $school->owner->email : '' }}</span>
              @else
                —
              @endif
            </dd>
            <dt>Joined</dt><dd class="mb-0">{{ optional($school->created_at)->format('d M Y') }}</dd>
          </dl>
        </div>
      </div>

      {{-- Plan --}}
      <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title">Plan</h3></div>
        <div class="card-body">
          @include('platform.partials.plan-badge', ['school' => $school])
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      {{-- Fees --}}
      <div class="card card-outline card-info">
        <div class="card-header"><h3 class="card-title">School fees (all terms)</h3></div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-sm-4 border-right">
              <div class="text-muted small">Billed</div>
              <div class="h4 mb-0">K{{ number_format($fees->billed, 2) }}</div>
            </div>
            <div class="col-sm-4 border-right">
              <div class="text-muted small">Collected</div>
              <div class="h4 mb-0 text-success">K{{ number_format($fees->collected, 2) }}</div>
            </div>
            <div class="col-sm-4">
              <div class="text-muted small">Outstanding</div>
              <div class="h4 mb-0 text-danger">K{{ number_format($fees->outstanding, 2) }}</div>
            </div>
          </div>
          <hr>
          <div class="d-flex flex-wrap justify-content-between small">
            <span>
              <i class="fas fa-file-invoice mr-1"></i> Bank transfers awaiting the school's approval:
              <strong>{{ $pendingManual }}</strong>
            </span>
          </div>
        </div>
      </div>

      {{-- Lenco money the platform holds for this school --}}
      <div class="card card-outline card-danger">
        <div class="card-header">
          <h3 class="card-title">Fees paid online (Lenco)</h3>
          <div class="card-tools">
            <a href="{{ route('platform.payouts.show', $school) }}" class="btn btn-sm {{ $lenco['owed'] > 0 ? 'btn-success' : 'btn-default' }}">
              <i class="fas fa-paper-plane mr-1"></i>{{ $lenco['owed'] > 0 ? 'Pay out' : 'Payouts' }}
            </a>
          </div>
        </div>
        <div class="card-body">
          <div class="row text-center">
            <div class="col-sm border-right">
              <div class="text-muted small">Fees collected</div>
              <div class="h5 mb-0">K{{ number_format($lenco['collected'], 2) }}</div>
            </div>
            <div class="col-sm border-right">
              <div class="text-muted small">4% service charge</div>
              <div class="h5 mb-0 text-muted">K{{ number_format($lenco['service_charges'], 2) }}</div>
            </div>
            <div class="col-sm border-right">
              <div class="text-muted small">Sent to school</div>
              <div class="h5 mb-0 text-success">K{{ number_format($lenco['sent_net'], 2) }}</div>
            </div>
            <div class="col-sm border-right">
              <div class="text-muted small">Deducted</div>
              <div class="h5 mb-0">K{{ number_format($lenco['deducted'], 2) }}</div>
            </div>
            <div class="col-sm">
              <div class="text-muted small">Still to send</div>
              <div class="h5 mb-0 {{ $lenco['owed'] > 0 ? 'text-danger' : '' }}">K{{ number_format($lenco['owed'], 2) }}</div>
            </div>
          </div>
        </div>
      </div>

      {{-- What the school actually uses --}}
      <div class="card">
        <div class="card-header"><h3 class="card-title">What this school uses</h3></div>
        <div class="card-body p-0 table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Feature</th><th class="text-right">Records</th><th class="text-right">Amount</th><th>Last used</th></tr></thead>
            <tbody>
              @foreach ($usage as $item)
                <tr class="{{ $item['count'] ? '' : 'text-muted' }}">
                  <td><i class="fas {{ $item['icon'] }} fa-fw mr-1"></i>{{ $item['feature'] }}</td>
                  <td class="text-right">{{ number_format($item['count']) }}</td>
                  <td class="text-right">{{ $item['detail'] ?? '' }}</td>
                  <td class="text-nowrap">
                    @if ($item['count'] && $item['last'])
                      {{ \Illuminate\Support\Carbon::parse($item['last'])->format('d M Y') }}
                    @else
                      <span class="badge badge-light border">Not used</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      {{-- Staff --}}
      <div class="card">
        <div class="card-header"><h3 class="card-title">Staff accounts</h3></div>
        <div class="card-body p-0 table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Email</th><th>Since</th></tr></thead>
            <tbody>
              @forelse ($staff as $user)
                <tr>
                  <td>
                    {{ $user->first_name }} {{ $user->last_name }}
                    @if ($user->id == $school->owner_id)
                      <span class="badge badge-warning ml-1">Owner</span>
                    @endif
                  </td>
                  <td class="text-capitalize">{{ $user->user_type }}</td>
                  <td>{{ $user->phone_number }}</td>
                  <td>{{ $user->email ?: '—' }}</td>
                  <td class="text-nowrap">{{ optional($user->created_at)->format('d M Y') }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No staff accounts.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Where parents pay this school --}}
      <div class="card">
        <div class="card-header"><h3 class="card-title">Payment details parents see</h3></div>
        <div class="card-body">
          @php($pd = $school->paymentDetail)
          @if ($pd)
            <div class="row">
              <div class="col-md-6">
                <h6 class="text-muted">Bank</h6>
                <dl class="mb-0 small">
                  <dt>Bank</dt><dd>{{ $pd->bank_name ?: '—' }} {{ $pd->bank_branch ? '(' . $pd->bank_branch . ')' : '' }}</dd>
                  <dt>Account name</dt><dd>{{ $pd->bank_account_name ?: '—' }}</dd>
                  <dt>Account number</dt><dd class="mb-0">{{ $pd->bank_account_number ?: '—' }}</dd>
                </dl>
              </div>
              <div class="col-md-6">
                <h6 class="text-muted">Mobile money</h6>
                <dl class="mb-0 small">
                  <dt>Provider</dt><dd>{{ $pd->mobile_money_provider ?: '—' }}</dd>
                  <dt>Name</dt><dd>{{ $pd->mobile_money_account_name ?: '—' }}</dd>
                  <dt>Number</dt><dd class="mb-0">{{ $pd->mobile_money_number ?: '—' }}</dd>
                </dl>
              </div>
            </div>
            <div class="small text-muted mt-2">Last changed {{ optional($pd->updated_at)->format('d M Y, H:i') }}</div>
          @else
            <p class="text-muted mb-0">This school hasn't set up bank or mobile money details, so parents can't pay by transfer.</p>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
