<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <!-- Google Tag Manager -->
  <script>
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.fetchPriority='low';j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-TXS83LFJ');
  </script>
  <!-- End Google Tag Manager -->
  <meta name="yandex-verification" content="102f1d7967f5d7b6" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title')</title>
  <link rel="icon" href="/favicon.ico" type="image/vnd.microsoft.icon" sizes="16x16 32x32 48x48">
  @stack('meta')
  <link rel="stylesheet" href="{{ asset('css/skill-comparison.css') }}">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=optional" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            serif: ['Newsreader', 'Georgia', 'serif'],
            sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
            mono: ['JetBrains Mono', 'monospace'],
          },
          colors: {
            paper: '#FAF9F6',
            ink: '#141413',
            muted: '#5C5B57',
            borderline: '#E5E2DC',
            emeraldTrust: '#0F5C4C',
            amberNote: '#FEF7E6',
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-screen flex flex-col bg-paper text-ink font-sans antialiased selection:bg-emeraldTrust selection:text-white">
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TXS83LFJ"
  height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
  <!-- End Google Tag Manager (noscript) -->
  @hasSection('status-message')
    <div class="border-b border-borderline bg-[#F3F1EC] text-xs text-muted">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <span class="inline-block w-2 h-2 rounded-full bg-emeraldTrust"></span>
          <span>@yield('status-message')</span>
        </div>
        <div class="font-mono text-[11px] text-ink/70">@yield('status-meta')</div>
      </div>
    </div>
  @endif
  <header class="sticky top-0 z-30 bg-paper/90 backdrop-blur-md border-b border-borderline">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 min-h-16 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
      <a href="{{ route('welcome') }}" class="flex shrink-0 items-center gap-2.5">
        <img src="{{ asset('images/logo.webp') }}" alt="" width="32" height="32" class="size-8 shrink-0 rounded-lg">
        <span class="font-serif text-xl font-semibold tracking-tight text-ink">skillshunter<span class="text-emeraldTrust">.net</span></span>
      </a>

      <nav aria-label="Primary" class="flex flex-wrap items-center gap-4 text-sm font-medium text-muted">
        <a href="{{ route('today.index') }}" class="hover:text-emeraldTrust">Today</a>
        <a href="{{ route('welcome') }}" @if (request()->routeIs('welcome')) aria-current="page" @endif class="hover:text-emeraldTrust">Skills</a>
        <a href="{{ route('prompts.index') }}" @if (request()->routeIs('prompts.*')) aria-current="page" @endif class="{{ request()->routeIs('prompts.*') ? 'text-emeraldTrust' : 'hover:text-emeraldTrust' }}">Prompts</a>
        @yield('navigation')
      </nav>

      <div class="flex empty:hidden basis-full flex-wrap items-center gap-2 sm:basis-auto">
        @yield('header-actions')
      </div>
    </div>
    @if (request()->routeIs('welcome', 'today.index', 'prompts.index'))
      <style>
        @keyframes solidarity-sway { 0%, 100% { transform: rotate(-2deg); } 50% { transform: rotate(2deg); } }
        .solidarity-scarves { position: absolute; top: 100%; left: max(1rem, calc((100% - 72rem) / 2 + 1.5rem)); display: flex; gap: 3px; pointer-events: none; }
        .solidarity-scarves svg { display: block; width: 43px; height: 46px; transform-origin: 50% 1px; animation: solidarity-sway 4s ease-in-out infinite; }
        .solidarity-scarves svg + svg { animation-delay: -1s; }
        @media (prefers-reduced-motion: reduce) { .solidarity-scarves svg { animation: none; } }
      </style>
      <div class="solidarity-scarves">
        <svg role="img" aria-label="Palestinian keffiyeh" viewBox="0 0 48 52">
          <defs>
            <clipPath id="palestine-scarf-clip"><path d="M2 2 Q13 4 24 2 Q35 4 46 2 Q43 15 36 27 Q31 37 24 46 Q17 37 12 27 Q5 15 2 2Z"/></clipPath>
            <pattern id="palestine-weave" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0H8 M0 4H8 M0 0V8 M4 0V8" stroke="#292929" stroke-width="1.1" opacity=".8"/></pattern>
            <linearGradient id="palestine-fold"><stop stop-color="#777" stop-opacity=".22"/><stop offset=".3" stop-color="#fff" stop-opacity="0"/><stop offset=".68" stop-color="#333" stop-opacity=".15"/><stop offset="1" stop-color="#fff" stop-opacity=".12"/></linearGradient>
          </defs>
          <path d="M2 2 Q13 4 24 2 Q35 4 46 2 Q43 15 36 27 Q31 37 24 46 Q17 37 12 27 Q5 15 2 2Z" fill="#f4f0e7" stroke="#4b4944" stroke-width=".8"/>
          <g clip-path="url(#palestine-scarf-clip)"><path d="M3 5H45V42H3Z" fill="url(#palestine-weave)"/><path d="M5 5 Q24 9 43 5 M7 10 Q24 14 41 10 M10 16 Q24 20 38 16 M13 22 Q24 26 35 22 M16 28 Q24 31 32 28 M19 34 Q24 36 29 34" fill="none" stroke="#f7f3eb" stroke-width="2"/><path d="M2 2H46V48H2Z" fill="url(#palestine-fold)"/></g>
          <path d="M3 3 Q24 7 45 3 M5 6 Q24 10 43 6" fill="none" stroke="#242424" stroke-width="1.4"/>
          <path d="M19 40l-1 3 M21 43l-1 3 M24 45v4 M27 43l1 3 M29 40l1 3" stroke="#46433e" stroke-width=".8" stroke-linecap="round"/>
        </svg>
        <svg role="img" aria-label="East Turkestan scarf" viewBox="0 0 48 52">
          <defs><linearGradient id="east-turkestan-fold"><stop stop-color="#075e8b" stop-opacity=".3"/><stop offset=".3" stop-color="#fff" stop-opacity=".1"/><stop offset=".7" stop-color="#075e8b" stop-opacity=".2"/><stop offset="1" stop-color="#fff" stop-opacity=".08"/></linearGradient></defs>
          <path d="M2 2 Q13 4 24 2 Q35 4 46 2 Q43 15 36 27 Q31 37 24 46 Q17 37 12 27 Q5 15 2 2Z" fill="#35a9e0" stroke="#187ca9" stroke-width=".8"/>
          <path d="M22 13a7 7 0 1 0 0 13 5.5 5.5 0 1 1 0-13Z" fill="#fff"/>
          <path d="M27 15l.9 2 2.2.2-1.6 1.5.4 2.2-1.9-1.1-1.9 1.1.4-2.2-1.6-1.5 2.2-.2Z" fill="#fff"/>
          <path d="M2 2 Q13 4 24 2 Q35 4 46 2 Q43 15 36 27 Q31 37 24 46 Q17 37 12 27 Q5 15 2 2Z" fill="url(#east-turkestan-fold)"/>
          <path d="M3 3 Q24 7 45 3 M5 6 Q24 10 43 6" fill="none" stroke="#e7f8ff" stroke-opacity=".65" stroke-width="1"/>
          <path d="M19 40l-1 3 M21 43l-1 3 M24 45v4 M27 43l1 3 M29 40l1 3" stroke="#187ca9" stroke-width=".8" stroke-linecap="round"/>
        </svg>
      </div>
    @endif
  </header>
  <main id="main-content" class="flex-1">
    @yield('content')
  </main>

  @include('layouts.partials.footer')

  @include('catalog.compare-tray')
  <script type="module" src="{{ asset('js/skill-comparison.js') }}"></script>
  <script type="module" src="{{ asset('js/catalog-usage.js') }}"></script>
  @if ($outcomeReceipt = session('catalogOutcome'))
    <span id="catalog-outcome-receipt" hidden data-kind="{{ $outcomeReceipt['kind'] }}" data-record-id="{{ $outcomeReceipt['record_id'] }}" data-tool="{{ $outcomeReceipt['tool'] }}" data-outcome="{{ $outcomeReceipt['outcome'] }}"></span>
  @endif
  @stack('scripts')
</body>
</html>
