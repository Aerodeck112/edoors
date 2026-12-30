@php
  $u = auth()->user();
  $menu = [
    ['Sinteză', 'panou.home', 'panou.view'], ['Cereri', 'panou.leads.index', 'leads.view'], ['Estimări și oferte', 'panou.estimates.index', 'estimates.view'],
    ['Catalog', 'panou.products.index', 'catalog.view'], ['Servicii și tarife', 'panou.tariffs.index', 'tariffs.view'], ['Conținut', 'panou.pages.index', 'content.view'],
    ['Media', 'panou.media.index', 'media.view'], ['Traduceri', 'panou.translations.index', 'translations.edit'], ['Showroom', 'panou.showroom.edit', 'showroom.edit'],
    ['Campanii', 'panou.campaigns.index', 'campaigns.edit'], ['Asistent', 'panou.kb.index', 'kb.view'], ['SEO și URL-uri', 'panou.seo.index', 'seo.view'],
    ['Notificări', 'panou.outbox.index', 'notifications.view'], ['Utilizatori', 'panou.users.index', 'users.manage'], ['Securitate', 'panou.security.index', 'security.view'],
    ['Actualizări', 'panou.updates.index', 'updates.manage'], ['Jurnal', 'panou.audit.index', 'audit.view'],
  ];
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Panou') · eDoors</title>
<link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
@vite(['resources/css/panou.css', 'resources/js/panou.js'])
</head>
<body class="{{ $u ? '' : 'p-gol' }}">
<a class="skip" href="#continut">Sari la conținut</a>
@if ($u)
<header class="p-antet">
  <a class="p-marca" href="{{ route('panou.home') }}">eDoors <span>Panou</span></a>
  <button type="button" class="p-meniu-btn" aria-expanded="false" aria-controls="p-meniu">Meniu</button>
  <div class="p-cont"><span>{{ $u->name }} · {{ $u->role->label() }}</span>
    <form method="post" action="{{ route('panou.logout') }}">@csrf<button class="p-leg" type="submit">Ieșire</button></form></div>
</header>
<nav class="p-meniu" id="p-meniu" aria-label="Meniul panoului"><ul>
  @foreach ($menu as [$label, $route, $perm])
    @if ($u->allows($perm) && Route::has($route))
      <li><a href="{{ route($route) }}" @if(request()->routeIs($route) || (substr_count($route, '.') > 1 && request()->routeIs(Str::beforeLast($route, '.').'.*')) || ($route === 'panou.products.index' && request()->routeIs('panou.collections.*')) || ($route === 'panou.seo.index' && request()->routeIs('panou.redirects.*'))) aria-current="page" @endif>{{ $label }}</a></li>
    @endif
  @endforeach
  <li><a href="{{ url('/') }}" target="_blank" rel="noopener">Vezi site-ul</a></li>
</ul></nav>
@endif
<main id="continut" class="p-main">
  @if (session('status'))<p class="p-aviz" role="status">{{ session('status') }}</p>@endif
  @if ($errors->any())<div class="p-aviz p-aviz--eroare" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @yield('content')
</main>
</body>
</html>
