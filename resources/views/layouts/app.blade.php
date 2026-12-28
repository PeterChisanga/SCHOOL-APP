<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>E-School Zambia</title>
  @include('partials.pwa-head')

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
  <!-- iCheck -->
  <link rel="stylesheet" href="{{ asset('plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
  <!-- Theme style -->
  <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">
  <!-- Light / dark theme layer -->
  <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
  <script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>

</head>
<body class="hold-transition sidebar-mini layout-fixed sidebar-collapse">

  @include('partials.pwa-runtime')
  @include('layouts.header')

<div class="content-wrapper p-5">

  @yield('content')
</div>

  @include('layouts.footer')
  @include('partials.mobile-bottom-nav')

<!-- ./wrapper -->

<!-- jQuery -->
<script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
<!-- Bootstrap 4 -->
<script src="{{ asset('plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<!-- ChartJS -->
<script src="{{ asset('plugins/chart.js/Chart.min.js') }}"></script>
<!-- AdminLTE App -->
<script src="{{ asset('dist/js/adminlte.js') }}"></script>
<!-- Sidebar state: collapsed by default, remembered across pages -->
<script>
  (function () {
    var KEY = 'e-school.sidebar';
    var $body = $('body');
    var $toggle = $('.main-header [data-widget="pushmenu"]');
    var $icon = $toggle.find('i');

    // The icon shows the state at a glance: hamburger when open,
    // double-chevron pointing right when collapsed (click to expand).
    function syncToggleIcon() {
      var collapsed = $body.hasClass('sidebar-collapse');
      $icon.toggleClass('fa-bars', !collapsed);
      $icon.toggleClass('fa-angle-double-right', collapsed);
    }

    // Start collapsed unless the user previously expanded the sidebar
    if (localStorage.getItem(KEY) === 'expanded') {
      $body.removeClass('sidebar-collapse');
    }
    syncToggleIcon();

    // Save the state whenever AdminLTE PushMenu toggles the sidebar
    $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', '[data-widget="pushmenu"]', function () {
      localStorage.setItem(KEY, $body.hasClass('sidebar-collapse') ? 'collapsed' : 'expanded');
      syncToggleIcon();
    });
  })();
</script>


</body>
</html>




