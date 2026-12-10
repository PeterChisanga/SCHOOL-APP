@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-calendar-alt"></i> Term Dates</h3>
            <form method="GET" action="{{ route('term-dates.index') }}" class="form-inline mt-2 mt-sm-0">
                <label for="year" class="mr-2">Year</label>
                <select name="year" id="year" class="form-control mr-2" onchange="this.form.submit()">
                    @foreach ($years as $option)
                        <option value="{{ $option }}" @if ($option === $year) selected @endif>{{ $option }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn btn-outline-primary">Show</button></noscript>
            </form>
        </div>
        <div class="card-body">
            <p class="text-muted">
                These ranges define each term's school days. They are used by the
                per-pupil attendance sheet and printed reports. Attendance outside
                these dates is still recorded, but not counted in a term sheet.
            </p>

            <form method="POST" action="{{ route('term-dates.update') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="year" value="{{ $year }}">

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 120px;">Term</th>
                                <th style="width: 220px;">Starts</th>
                                <th style="width: 220px;">Ends</th>
                                <th>School days</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($terms as $term)
                                <tr>
                                    <td class="align-middle"><strong>{{ $term->label() }}</strong></td>
                                    <td>
                                        <input type="date" name="starts_on[{{ $term->term }}]"
                                               class="form-control" required
                                               value="{{ old('starts_on.' . $term->term, $term->starts_on->toDateString()) }}">
                                    </td>
                                    <td>
                                        <input type="date" name="ends_on[{{ $term->term }}]"
                                               class="form-control" required
                                               value="{{ old('ends_on.' . $term->term, $term->ends_on->toDateString()) }}">
                                    </td>
                                    <td class="align-middle">{{ count($term->schoolDays()) }} weekdays</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save term dates</button>
            </form>
        </div>
    </div>
</div>
@endsection
