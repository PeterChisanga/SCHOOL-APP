@extends('layouts.platform')

@section('title', 'Lenco payouts')
@section('heading', 'Lenco payouts')
@section('actions')
  @if ($showAll)
    <a href="{{ route('platform.payouts.index') }}" class="btn btn-default btn-sm">Only schools with Lenco payments</a>
  @else
    <a href="{{ route('platform.payouts.index', ['all' => 1]) }}" class="btn btn-default btn-sm">Show every school</a>
  @endif
@endsection

@section('content')
  <p class="text-muted">
    Fees parents pay by mobile money go through Lenco into the platform's account. Parents also pay a 4% service
    charge on top, which the platform keeps. Send each school its fees and record it here, so you and the school can
    see which payments have been sent and which haven't.
  </p>

  <div class="row">
    <div class="col-lg col-md-4 col-sm-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3>K{{ number_format($totals['owed'], 2) }}</h3>
          <p>Still to send · {{ $totals['owed_count'] }} payment(s), {{ $totals['owed_schools'] }} school(s)</p>
        </div>
        <div class="icon"><i class="fas fa-hourglass-half"></i></div>
      </div>
    </div>
    <div class="col-lg col-md-4 col-sm-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3>K{{ number_format($totals['sent_net'], 2) }}</h3>
          <p>Sent to schools</p>
        </div>
        <div class="icon"><i class="fas fa-paper-plane"></i></div>
      </div>
    </div>
    <div class="col-lg col-md-4 col-sm-6">
      <div class="small-box bg-secondary">
        <div class="inner">
          <h3>K{{ number_format($totals['deducted'], 2) }}</h3>
          <p>Deducted (charges, commission)</p>
        </div>
        <div class="icon"><i class="fas fa-minus-circle"></i></div>
      </div>
    </div>
    <div class="col-lg col-md-4 col-sm-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3>K{{ number_format($totals['service_charges'], 2) }}</h3>
          <p>Earned from the 4% service charge</p>
        </div>
        <div class="icon"><i class="fas fa-percent"></i></div>
      </div>
    </div>
    <div class="col-lg col-md-4 col-sm-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3>K{{ number_format($totals['collected'], 2) }}</h3>
          <p>School fees paid through Lenco @if ($totals['pending'] > 0)<span class="stat-sub">· K{{ number_format($totals['pending'], 2) }} awaiting confirmation</span>@endif</p>
        </div>
        <div class="icon"><i class="fas fa-mobile-alt"></i></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">By school</h3></div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>School</th>
            <th class="text-right">Collected</th>
            <th class="text-right" title="Kept by the platform, paid by parents on top of the fee">4% charge</th>
            <th class="text-right">Sent</th>
            <th class="text-right">Deducted</th>
            <th class="text-right">Still to send</th>
            <th>Last payout</th>
            <th>Send to</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($schools as $row)
            @php($s = $row['summary'])
            @php($pd = $row['school']->paymentDetail)
            <tr>
              <td>
                <a href="{{ route('platform.payouts.show', $row['school']) }}" class="font-weight-bold">{{ $row['school']->name }}</a>
                @if ($s['pending_count'])
                  <div class="small text-muted">{{ $s['pending_count'] }} payment(s) awaiting Lenco confirmation</div>
                @endif
              </td>
              <td class="text-right">K{{ number_format($s['collected'], 2) }}</td>
              <td class="text-right text-muted">K{{ number_format($s['service_charges'], 2) }}</td>
              <td class="text-right">K{{ number_format($s['sent_net'], 2) }}</td>
              <td class="text-right">K{{ number_format($s['deducted'], 2) }}</td>
              <td class="text-right">
                @if ($s['owed'] > 0)
                  <strong class="text-danger">K{{ number_format($s['owed'], 2) }}</strong>
                  <div class="small text-muted">{{ $s['owed_count'] }} payment(s)</div>
                @else
                  <span class="badge badge-success">All sent</span>
                @endif
              </td>
              <td class="text-nowrap">{{ $s['last_paid_at'] ? \Illuminate\Support\Carbon::parse($s['last_paid_at'])->format('d M Y') : '—' }}</td>
              <td class="small">
                @if ($pd && $pd->bank_account_number)
                  {{ $pd->bank_name }} · {{ $pd->bank_account_number }}
                @elseif ($pd && $pd->mobile_money_number)
                  {{ $pd->mobile_money_provider }} · {{ $pd->mobile_money_number }}
                @else
                  <span class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i>No account details</span>
                @endif
              </td>
              <td class="text-right text-nowrap">
                @if ($s['owed'] > 0)
                  <a href="{{ route('platform.payouts.show', $row['school']) }}#payout" class="btn btn-sm btn-success">
                    <i class="fas fa-paper-plane mr-1"></i>Pay out all
                  </a>
                @else
                  <a href="{{ route('platform.payouts.show', $row['school']) }}" class="btn btn-sm btn-default">View</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center text-muted py-4">No school has received Lenco payments yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Recent payouts</h3></div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date sent</th><th>School</th><th class="text-right">Sent</th><th class="text-right">Deducted</th><th>Method</th><th>Reference</th><th>Recorded by</th></tr></thead>
        <tbody>
          @forelse ($recentPayouts as $payout)
            <tr>
              <td class="text-nowrap">{{ $payout->paid_at->format('d M Y') }}</td>
              <td><a href="{{ route('platform.payouts.show', $payout->school_id) }}">{{ optional($payout->school)->name }}</a></td>
              <td class="text-right">K{{ number_format($payout->amount, 2) }}</td>
              <td class="text-right">{{ $payout->deduction > 0 ? 'K' . number_format($payout->deduction, 2) : '—' }}</td>
              <td>{{ $payout->method_label }}</td>
              <td>{{ $payout->reference ?: '—' }}</td>
              <td>{{ $payout->paidBy->first_name }} {{ $payout->paidBy->last_name }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-3">No payouts recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
