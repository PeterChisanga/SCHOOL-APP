@extends('layouts.app')

@section('content')
@include('partials.payment-theme')

<div class="pp-wrap pp-wide">
    @include('partials.parent-portal-nav')

    <div class="card border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="fas fa-lock"></i> Results unavailable</h5>
        </div>
        <div class="card-body">
            <p class="mb-2">
                <strong>{{ $pupil->first_name }} {{ $pupil->last_name }}</strong>'s results are
                released only when the fee balance is cleared.
            </p>
            <p class="mb-3">
                Outstanding balance:
                <strong class="text-danger">TZS {{ number_format((float) $outstanding, 2) }}</strong>
            </p>
            <a href="{{ route('parent.payments', $pupil->id) }}" class="btn btn-primary">
                <i class="fas fa-wallet"></i> View fees &amp; pay
            </a>
        </div>
    </div>
</div>
@endsection
