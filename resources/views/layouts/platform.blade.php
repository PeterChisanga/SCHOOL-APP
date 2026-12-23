<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{ asset('images/logo_school.png') }}" type="image/x-icon">
  <title>@yield('title', 'Platform') · E-School Platform</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">
  <style>
    .platform-badge { font-size: .7rem; letter-spacing: .04em; text-transform: uppercase; }
    .table td, .table th { vertical-align: middle; }
    .stat-sub { font-size: .85rem; opacity: .85; }
  </style>
  @stack('styles')
</head>
{{-- Platform layout: the app owner's area across all schools. Separate from
     layouts.app (one school's staff), whose header assumes a school. --}}
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-dark navbar-gray-dark">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button" title="Toggle sidebar"><i class="fas fa-bars"></i></a>
      </li>
    </ul>
    <span class="navbar-text text-white ml-2">
      <strong>E-School Platform</strong>
      <span class="badge badge-warning platform-badge ml-2">All schools</span>
    </span>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <span class="nav-link text-white-50">
          <i class="fas fa-user-shield mr-1"></i>{{ Auth::user()->first_name }} {{ Auth::user()->last_name }}
        </span>
      </li>
    </ul>
  </nav>

  <aside class="main-sidebar sidebar-dark-warning elevation-4">
    <a href="{{ route('platform.dashboard') }}" class="brand-link">
      <i class="fas fa-globe-africa ml-3 mr-2"></i>
      <span class="brand-text font-weight-light">Platform Admin</span>
    </a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
          <li class="nav-item">
            <a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}">
              <i class="nav-icon fas fa-tachometer-alt"></i><p>Overview</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('platform.schools.index') }}" class="nav-link {{ request()->routeIs('platform.schools.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-school"></i><p>Schools</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('platform.payouts.index') }}" class="nav-link {{ request()->routeIs('platform.payouts.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-hand-holding-usd"></i><p>Lenco payouts</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('platform.admins.index') }}" class="nav-link {{ request()->routeIs('platform.admins.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user-shield"></i><p>Platform admins</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('logout') }}" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt text-danger"></i><p class="text-danger">Logout</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
          <h1 class="m-0 text-dark">@yield('heading')</h1>
          <div>@yield('actions')</div>
        </div>
      </div>
    </div>
    <section class="content">
      <div class="container-fluid">
        @if (session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @yield('content')
      </div>
    </section>
  </div>

  <footer class="main-footer">
    <strong>E-School Platform</strong> &middot; all schools
  </footer>
</div>

<script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('dist/js/adminlte.js') }}"></script>
@stack('scripts')
</body>
</html>
