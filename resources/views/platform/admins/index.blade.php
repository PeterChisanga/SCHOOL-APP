@extends('layouts.platform')

@section('title', 'Platform admins')
@section('heading', 'Platform admins')

@section('content')
  <div class="row">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Who can see and manage every school</h3>
        </div>
        <div class="card-body p-0 table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Name</th><th>Logs in with</th><th>Email</th><th>Added</th><th></th></tr></thead>
            <tbody>
              @foreach ($admins as $admin)
                <tr>
                  <td>
                    {{ $admin->first_name }} {{ $admin->last_name }}
                    @if ($admin->id === Auth::id())
                      <span class="badge badge-info ml-1">You</span>
                    @endif
                  </td>
                  <td>{{ $admin->phone_number }}</td>
                  <td>{{ $admin->email ?: '—' }}</td>
                  <td class="text-nowrap">{{ optional($admin->created_at)->format('d M Y') }}</td>
                  <td class="text-right">
                    @if ($admin->id !== Auth::id() && $admins->count() > 1)
                      <form method="POST" action="{{ route('platform.admins.destroy', $admin) }}"
                            data-name="{{ $admin->first_name }} {{ $admin->last_name }}"
                            onsubmit="return confirm('Remove ' + this.dataset.name + '? They will no longer be able to log in.');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-xs"><i class="fas fa-user-times mr-1"></i>Remove</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      <p class="text-muted small">
        Platform admins don't belong to any school. They see every school, Lenco payouts and this list.
        You can't remove yourself, and there's always at least one.
      </p>
    </div>

    <div class="col-lg-5">
      <div class="card card-outline card-warning">
        <div class="card-header"><h3 class="card-title">Add a platform admin</h3></div>
        <form method="POST" action="{{ route('platform.admins.store') }}" autocomplete="off">
          @csrf
          <div class="card-body">
            @if ($errors->any())
              <div class="alert alert-danger py-2">
                @foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach
              </div>
            @endif
            <div class="form-row">
              <div class="form-group col-sm-6">
                <label for="first_name">First name</label>
                <input id="first_name" name="first_name" class="form-control" value="{{ old('first_name') }}" required>
              </div>
              <div class="form-group col-sm-6">
                <label for="last_name">Last name</label>
                <input id="last_name" name="last_name" class="form-control" value="{{ old('last_name') }}" required>
              </div>
            </div>
            <div class="form-group">
              <label for="phone_number">Phone number</label>
              <input id="phone_number" name="phone_number" class="form-control" value="{{ old('phone_number') }}" required>
              <small class="form-text text-muted">They log in with this. It must not already belong to a school account.</small>
            </div>
            <div class="form-group">
              <label for="email">Email <span class="text-muted font-weight-normal">(optional)</span></label>
              <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="form-row">
              <div class="form-group col-sm-6">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
                <small class="form-text text-muted">At least 8 characters.</small>
              </div>
              <div class="form-group col-sm-6 mb-0">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button class="btn btn-warning"><i class="fas fa-user-plus mr-1"></i>Add platform admin</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
