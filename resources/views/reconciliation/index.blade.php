@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-mobile-alt"></i> Online payments (Lenco)</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">
                When parents pay school fees by mobile money through E-School, the money goes to E-School's Lenco account first.
                E-School then sends it on to your school. This page shows what has been received for your school, what has been
                sent to you, and what is still to come.
            </p>

            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>K{{ number_format($summary['collected'], 2) }}</h3>
                            <p>Paid by parents online</p>
                        </div>
                        <div class="icon"><i class="fas fa-mobile-alt"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>K{{ number_format($summary['sent_net'], 2) }}</h3>
                            <p>Sent to your school</p>
                        </div>
                        <div class="icon"><i class="fas fa-paper-plane"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-secondary">
                        <div class="inner">
                            <h3>K{{ number_format($summary['deducted'], 2) }}</h3>
                            <p>Deducted (charges)</p>
                        </div>
                        <div class="icon"><i class="fas fa-minus-circle"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>K{{ number_format($summary['owed'], 2) }}</h3>
                            <p>Still to be sent to you</p>
                        </div>
                        <div class="icon"><i class="fas fa-hourglass-half"></i></div>
                    </div>
                </div>
            </div>
            @if ($summary['pending_count'])
                <p class="small text-muted mb-0">
                    K{{ number_format($summary['pending'], 2) }} in {{ $summary['pending_count'] }} more payment(s) is still awaiting
                    confirmation from the mobile money network and isn't counted above yet.
                </p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Money sent to your school</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Date sent</th>
                        <th class="text-right">Parent payments</th>
                        <th class="text-right">Deducted</th>
                        <th class="text-right">Sent to you</th>
                        <th>How</th>
                        <th>Reference</th>
                    </tr>
                </thead>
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
                            <td>{{ $payout->reference ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Nothing has been sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Each online payment</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Date</th><th>Pupil</th><th>Reference</th><th class="text-right">Amount</th><th>Sent to your school?</th></tr></thead>
                <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($t->date)->format('d M Y') }}</td>
                            <td>{{ optional(optional($t->payment)->pupil)->first_name }} {{ optional(optional($t->payment)->pupil)->last_name }}</td>
                            <td class="small text-monospace">{{ $t->receipt_number }}</td>
                            <td class="text-right">K{{ number_format($t->amount, 2) }}</td>
                            <td>
                                @if ($t->status === 'pending')
                                    <span class="badge badge-light border">Awaiting confirmation</span>
                                @elseif ($t->payout)
                                    <span class="badge badge-success">Sent</span>
                                    <span class="small text-muted">{{ $t->payout->paid_at->format('d M Y') }}{{ $t->payout->reference ? ' · ' . $t->payout->reference : '' }}</span>
                                @else
                                    <span class="badge badge-warning">Not sent yet</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No parent has paid online yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="card-footer">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
