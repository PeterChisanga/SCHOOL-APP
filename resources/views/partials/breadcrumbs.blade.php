{{-- @include('partials.breadcrumbs', ['crumbs' => [['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Current page']]]) --}}
@if(!empty($crumbs))
<nav class="tt-crumbs" aria-label="Breadcrumb">
    <ol>
        @foreach($crumbs as $i => $crumb)
            <li>
                @if($i > 0)<span class="tt-crumb-sep" aria-hidden="true">/</span>@endif
                @if(!empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @else
                    <span aria-current="page">{{ $crumb['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
