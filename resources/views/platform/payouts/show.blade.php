@extends('layouts.platform')

@section('title', 'Payouts · ' . $school->name)
@section('heading')
  Lenco payouts · {{ $school->name }}
@endsection
@section('actions')
  <a href="{{ route('platform.schools.show', $school) }}" class="btn btn-default btn-sm"><i class="fas fa-school mr-1"></i> School</a>
  <a href="{{ route('platform.payouts.index') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> All payouts</a>
@endsection

@section('content')
  <div class="row">
    @foreach ([
      ['Still to send', $summary['owed'], $summary['owed_count'] . ' payment(s)', 'bg-danger', 'fa-hourglass-half'],
      ['Sent to school', $summary['sent_net'], $summary['payouts_count'] . ' payout(s)', 'bg-success', 'fa-paper-plane'],
      ['Deducted', $summary['deducted'], 'charges, commission', 'bg-secondary', 'fa-minus-circle'],
      ['4% service charge', $summary['service_charges'], 'kept by the platform', 'bg-warning', 'fa-percent'],
      ['Fees paid (Lenco)', $summary['collected'], $summary['pending_count'] ? $summary['pending_count'] . ' more awaiting confirmation' : 'all confirmed', 'bg-info', 'fa-mobile-alt'],
    ] as [$label, $value, $sub, $color, $icon])
      <div class="col-lg col-md-4 col-sm-6">
        <div class="info-box">
          <span class="info-box-icon {{ $color }}"><i class="fas {{ $icon }}"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">{{ $label }}</span>
            <span class="info-box-number">K{{ number_format($value, 2) }}</span>
            <span class="small text-muted">{{ $sub }}</span>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row">
    <div class="col-lg-4">
      <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title">Send the money to</h3></div>
        <div class="card-body">
          @php($pd = $school->paymentDetail)
          @if ($pd && ($pd->bank_account_number || $pd->mobile_money_number))
            @if ($pd->bank_account_number)
              <h6 class="text-muted mb-1">Bank</h6>
              <dl class="small mb-3">
                <dt>Bank</dt><dd>{{ $pd->bank_name ?: '—' }} {{ $pd->bank_branch ? '(' . $pd->bank_branch . ')' : '' }}</dd>
                <dt>Account name</dt><dd>{{ $pd->bank_account_name ?: '—' }}</dd>
                <dt>Account number</dt><dd>{{ $pd->bank_account_number }}</dd>
                @if ($pd->bank_swift_code)<dt>SWIFT</dt><dd>{{ $pd->bank_swift_code }}</dd>@endif
              </dl>
            @endif
            @if ($pd->mobile_money_number)
              <h6 class="text-muted mb-1">Mobile money</h6>
              <dl class="small mb-0">
                <dt>Provider</dt><dd>{{ $pd->mobile_money_provider ?: '—' }}</dd>
                <dt>Name</dt><dd>{{ $pd->mobile_money_account_name ?: '—' }}</dd>
                <dt>Number</dt><dd class="mb-0">{{ $pd->mobile_money_number }}</dd>
              </dl>
            @endif
            <div class="small text-muted mt-2">These are the details the school set for parents. Last changed {{ optional($pd->updated_at)->format('d M Y') }}.</div>
          @else
            <p class="text-warning mb-2"><i class="fas fa-exclamation-triangle mr-1"></i>This school hasn't entered bank or mobile money details.</p>
          @endif
          @if ($school->owner)
            <hr>
            <div class="small">
              <strong>Owner:</strong> {{ $school->owner->first_name }} {{ $school->owner->last_name }}<br>
              {{ $school->owner->phone_number }}{{ $school->owner->email ? ' · ' . $school->owner->email : '' }}
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card card-outline card-success" id="payout">
        <div class="card-header"><h3 class="card-title">Record a payout</h3></div>
        @if ($unsent->isEmpty())
          <div class="card-body">
            <p class="mb-0 text-muted"><i class="fas fa-check-circle text-success mr-1"></i>Nothing to send: every Lenco payment for this school has been paid out.</p>
          </div>
        @else
          <form method="POST" action="{{ route('platform.payouts.store', $school) }}" id="payout-form">
            @csrf
            <div class="card-body">
              @if ($errors->any())
                <div class="alert alert-danger py-2">
                  @foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach
                </div>
              @endif

              <p class="small text-muted mb-2">
                All unsent payments are ticked. Untick any you're not sending now.
              </p>
              <div class="table-responsive border rounded mb-3" style="max-height: 280px; overflow-y: auto;">
                <table class="table table-sm mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th style="width:2rem;"><input type="checkbox" id="check-all" checked title="Tick or untick all"></th>
                      <th>Date</th><th>Pupil</th><th>Lenco reference</th><th class="text-right">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @php($ticked = old('transactions') ? array_map('intval', old('transactions')) : null)
                    @foreach ($unsent as $t)
                      <tr>
                        <td><input type="checkbox" class="pay-tx" name="transactions[]" value="{{ $t->id }}" data-amount="{{ $t->amount }}"
                                   {{ $ticked === null || in_array($t->id, $ticked, true) ? 'checked' : '' }}></td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($t->date)->format('d M Y') }}</td>
                        <td>{{ optional(optional($t->payment)->pupil)->first_name }} {{ optional(optional($t->payment)->pupil)->last_name }}</td>
                        <td class="small text-monospace">{{ $t->receipt_number }}</td>
                        <td class="text-right">K{{ number_format($t->amount, 2) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <div class="form-row">
                <div class="form-group col-md-4">
                  <label>Payments ticked</label>
                  <div class="h5 mb-0">K<span id="gross">0.00</span> <small class="text-muted">(<span id="count">0</span>)</small></div>
                </div>
                <div class="form-group col-md-4">
                  <label for="deduction">Deduction (K)</label>
                  <input id="deduction" type="number" name="deduction" step="0.01" min="0" class="form-control" value="{{ old('deduction', '0') }}">
                </div>
                <div class="form-group col-md-4">
                  <label>Amount you're sending</label>
                  <div class="h5 mb-0 text-success">K<span id="net">0.00</span></div>
                </div>
              </div>
              <div class="form-group" id="deduction-reason-group">
                <label for="deduction_reason">What is the deduction for?</label>
                <input id="deduction_reason" name="deduction_reason" class="form-control" maxlength="255"
                       placeholder="e.g. Lenco charges 1.5%, platform commission" value="{{ old('deduction_reason') }}">
              </div>
              <div class="form-row">
                <div class="form-group col-md-4">
                  <label for="method">Sent by</label>
                  <select id="method" name="method" class="form-control" required>
                    @foreach ($methods as $value => $label)
                      <option value="{{ $value }}" {{ old('method', 'bank_transfer') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group col-md-4">
                  <label for="reference">Transfer reference</label>
                  <input id="reference" name="reference" class="form-control" maxlength="150" required value="{{ old('reference') }}">
                </div>
                <div class="form-group col-md-4">
                  <label for="paid_at">Date sent</label>
                  <input id="paid_at" type="date" name="paid_at" class="form-control" required max="{{ now()->toDateString() }}"
                         value="{{ old('paid_at', now()->toDateString()) }}">
                </div>
              </div>
              <div class="form-group mb-0">
                <label for="notes">Notes <span class="text-muted font-weight-normal">(optional)</span></label>
                <input id="notes" name="notes" class="form-control" maxlength="255" value="{{ old('notes') }}">
              </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
              <span class="small text-muted">The school owner gets an email with the amount and reference.</span>
              <button class="btn btn-success" id="payout-submit"><i class="fas fa-paper-plane mr-1"></i>Record payout</button>
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Every Lenco payment for this school</h3>
      <span class="float-right small text-muted">The 4% charge started on 25 Sep 2026; earlier payments had none.</span>
    </div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead>
          <tr>
            <th>Date</th><th>Pupil</th><th>Lenco reference</th>
            <th class="text-right">Parent paid</th>
            <th class="text-right" title="Kept by the platform">4% charge</th>
            <th class="text-right" title="Owed to the school">School's share</th>
            <th>Sent to school?</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($transactions as $t)
            <tr>
              <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($t->date)->format('d M Y') }}</td>
              <td>{{ optional(optional($t->payment)->pupil)->first_name }} {{ optional(optional($t->payment)->pupil)->last_name }}</td>
              <td class="small text-monospace">{{ $t->receipt_number }}</td>
              <td class="text-right">K{{ number_format($t->total_paid, 2) }}</td>
              <td class="text-right text-muted">{{ (float) $t->service_charge > 0 ? 'K' . number_format($t->service_charge, 2) : '—' }}</td>
              <td class="text-right">K{{ number_format($t->amount, 2) }}</td>
              <td>
                @if ($t->status === 'pending')
                  <span class="badge badge-light border">Awaiting Lenco confirmation</span>
                @elseif ($t->payout)
                  <span class="badge badge-success">Sent</span>
                  <span class="small text-muted">{{ $t->payout->paid_at->format('d M Y') }}{{ $t->payout->reference ? ' · ' . $t->payout->reference : '' }}</span>
                @else
                  <span class="badge badge-danger">Not sent</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-3">No Lenco payments for this school.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Payouts to this school</h3></div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date sent</th><th class="text-right">Payments</th><th class="text-right">Deducted</th><th class="text-right">Sent</th><th>Method</th><th>Reference</th><th>Recorded by</th></tr></thead>
        <tbody>
          @forelse ($payouts as $payout)
            <tr>
              <td class="text-nowrap">{{ $payout->paid_at->format('d M Y') }}</td>
              <td class="text-right">K{{ number_format($payout->gross_amount, 2) }} <span class="text-muted small">({{ $payout->transactions_count }})</span></td>
              <td class="text-right">
                {{ $payout->deduction > 0 ? 'K' . number_format($payout->deduction, 2) : '—' }}
                @if ($payout->deduction_reason)<div class="small text-muted">{{ $payout->deduction_reason }}</div>@endif
              </td>
              <td class="text-right font-weight-bold">K{{ number_format($payout->amount, 2) }}</td>
              <td>{{ $payout->method_label }}</td>
              <td>
                {{ $payout->reference ?: '—' }}
                @if ($payout->notes)<div class="small text-muted">{{ $payout->notes }}</div>@endif
              </td>
              <td>{{ $payout->paidBy->first_name }} {{ $payout->paidBy->last_name }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-3">Nothing has been sent to this school yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    var form = document.getElementById('payout-form');
    if (!form) return;

    var boxes = form.querySelectorAll('.pay-tx');
    var all = document.getElementById('check-all');
    var deduction = document.getElementById('deduction');
    var reasonGroup = document.getElementById('deduction-reason-group');

    // Work in ngwee to avoid floating point drift.
    function recalc() {
      var gross = 0, count = 0;
      boxes.forEach(function (b) {
        if (b.checked) { gross += Math.round(parseFloat(b.dataset.amount) * 100); count++; }
      });
      var cut = Math.round((parseFloat(deduction.value) || 0) * 100);
      document.getElementById('gross').textContent = (gross / 100).toFixed(2);
      document.getElementById('count').textContent = count;
      document.getElementById('net').textContent = (Math.max(gross - cut, 0) / 100).toFixed(2);
      deduction.max = (gross / 100).toFixed(2);
      reasonGroup.style.display = cut > 0 ? '' : 'none';
      document.getElementById('deduction_reason').required = cut > 0;
      document.getElementById('payout-submit').disabled = count === 0;
      all.checked = count === boxes.length;
      all.indeterminate = count > 0 && count < boxes.length;
    }

    all.addEventListener('change', function () {
      boxes.forEach(function (b) { b.checked = all.checked; });
      recalc();
    });
    boxes.forEach(function (b) { b.addEventListener('change', recalc); });
    deduction.addEventListener('input', recalc);

    form.addEventListener('submit', function (e) {
      var msg = 'Record K' + document.getElementById('net').textContent + ' sent to this school for '
        + document.getElementById('count').textContent + ' payment(s)?';
      if (!confirm(msg)) e.preventDefault();
    });

    recalc();
  })();
</script>
@endpush
