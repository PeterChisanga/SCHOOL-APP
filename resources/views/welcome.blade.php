<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>E-School Zambia Home</title>
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('style.css') }}?v={{ filemtime(public_path('style.css')) }}" />
<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Nunito:wght@600&family=Poppins:wght@100;200;300;400;600;700&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/font-awesome@4.7.0/css/font-awesome.css"
    />
  </head>

  <body>
    <section class="header">
      @include('partials.public-nav', ['navVariant' => 'site-header--overlay'])
      <div class="text-box">
        <h1>Building a better school together.</h1>
        <div class="hero-actions">
          <a href="/login" class="hero-btn">Staff Login</a>
          <a href="/users/create" class="hero-btn hero-btn--outline">Register Your School</a>
          <a href="/parent/search" class="hero-btn hero-btn--green">Parent Portal</a>
        </div>
      </div>
    </section>

    <!-- ------------ footer ---------- -->
    @include('footer')
@include('partials.pwa-runtime')
  </body>
</html>
