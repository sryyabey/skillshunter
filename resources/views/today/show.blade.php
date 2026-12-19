@extends('layouts.public')
@section('title', $review->title.' | Today | SkillsHunter')
@php
  $articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $review->title,
    'description' => $review->summary,
    'mainEntityOfPage' => route('today.show', $review),
    'publisher' => ['@type' => 'Organization', 'name' => 'SkillsHunter', 'url' => route('welcome')],
  ];
  if ($review->published_at) {
    $articleSchema['datePublished'] = $review->published_at->toAtomString();
  }
  $shareImage = asset('images/today-share.png');
@endphp
@push('meta')
  <meta name="description" content="{{ $review->summary }}">
  <link rel="canonical" href="{{ route('today.show', $review) }}">
  <meta property="og:type" content="article">
  <meta property="og:site_name" content="SkillsHunter">
  <meta property="og:title" content="{{ $review->title }}">
  <meta property="og:description" content="{{ $review->summary }}">
  <meta property="og:url" content="{{ route('today.show', $review) }}">
  <meta property="og:image" content="{{ $shareImage }}">
  <meta property="og:image:width" content="1732">
  <meta property="og:image:height" content="908">
  <meta property="og:image:alt" content="SkillsHunter Today: skills and prompts, put to the test">
  @if ($review->published_at)
    <meta property="article:published_time" content="{{ $review->published_at->toAtomString() }}">
  @endif
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="{{ $shareImage }}">
  <meta name="twitter:title" content="{{ $review->title }}">
  <meta name="twitter:description" content="{{ $review->summary }}">
  <script type="application/ld+json">{!! json_encode($articleSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
@endpush
@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
  <a href="{{ route('today.index') }}" class="text-sm text-emeraldTrust">← All daily trials</a>
  <p class="text-xs font-mono uppercase text-emeraldTrust mt-8 mb-4">{{ $review->review_date->format('F j, Y') }} · {{ $review->kind }}</p>
  <h1 class="font-serif text-4xl sm:text-5xl mb-5">{{ $review->title }}</h1>
  @if ($review->published_at)
    <p class="text-sm text-muted mb-4">Published <time datetime="{{ $review->published_at->toAtomString() }}">{{ $review->published_at->format('F j, Y') }}</time></p>
  @endif
  <p class="text-lg text-muted leading-relaxed mb-8">{{ $review->summary }}</p>
  <p class="text-sm border-y border-borderline py-4 mb-8">Tested with {{ $review->model }} · <a class="text-emeraldTrust underline" href="{{ $review->skill ? route('detail', $review->skill->slug) : route('prompts.show', $review->prompt->slug) }}">View the original {{ $review->kind }}</a></p>
  @php
    $shareUrl = route('today.show', $review);
    $shareLinks = [
      'Reddit' => 'https://www.reddit.com/submit?'.http_build_query(['url' => $shareUrl, 'title' => $review->title], '', '&', PHP_QUERY_RFC3986),
      'Facebook' => 'https://www.facebook.com/sharer/sharer.php?'.http_build_query(['u' => $shareUrl], '', '&', PHP_QUERY_RFC3986),
      'X' => 'https://x.com/intent/tweet?'.http_build_query(['url' => $shareUrl, 'text' => $review->title], '', '&', PHP_QUERY_RFC3986),
      'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?'.http_build_query(['url' => $shareUrl], '', '&', PHP_QUERY_RFC3986),
    ];
  @endphp
  <details class="mb-8 group">
    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-full border border-borderline bg-white px-5 text-sm font-semibold text-ink hover:border-emeraldTrust focus-visible:outline-emeraldTrust [&::-webkit-details-marker]:hidden">
      <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/></svg>
      Share <span aria-hidden="true" class="transition-transform group-open:rotate-180">⌄</span>
    </summary>
    <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Share options">
      <button type="button" data-copy-today="" data-url="{{ $shareUrl }}" aria-label="Copy article link" title="Copy link" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-ink hover:border-emeraldTrust hover:text-emeraldTrust focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg></button>
      @foreach ($shareLinks as $platform => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Share on {{ $platform }} (opens in a new tab)" title="Share on {{ $platform }}" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-ink hover:border-emeraldTrust hover:text-emeraldTrust focus-visible:outline-emeraldTrust">
          @if ($platform === 'Reddit')
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><ellipse cx="12" cy="14" rx="8" ry="5.5"/><circle cx="8.5" cy="13.5" r=".8" fill="currentColor"/><circle cx="15.5" cy="13.5" r=".8" fill="currentColor"/><path d="M9 16.5c1.7 1 4.3 1 6 0M12 8.5l1-4 3.2.7"/><circle cx="18" cy="5.5" r="1.5"/><path d="M4.5 12a2 2 0 1 1 1-3.5M19.5 12a2 2 0 1 0-1-3.5"/></svg>
          @elseif ($platform === 'Facebook')
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-8h2.8l.4-3h-3.2V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9a22 22 0 0 0-2.4-.1c-2.4 0-4 1.4-4 4.1V10H7.7v3h2.7v8h3.1Z"/></svg>
          @elseif ($platform === 'X')
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.5 22H2.3l7.3-8.4L1.9 2h6.5l4.4 6.8L18.9 2Zm-1.1 18h1.7L7.4 3.9H5.6L17.8 20Z"/></svg>
          @else
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M5 3a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM3.3 8.5h3.4V21H3.3V8.5Zm5.6 0h3.2v1.7h.1c.5-.9 1.6-2 3.4-2 3.6 0 4.3 2.3 4.3 5.4V21h-3.4v-6.6c0-1.6 0-3.6-2.2-3.6s-2.5 1.7-2.5 3.5V21H8.9V8.5Z"/></svg>
          @endif
        </a>
      @endforeach
      <button type="button" data-copy-today="Instagram" data-url="{{ $shareUrl }}" aria-label="Copy link for Instagram" title="Copy link for Instagram" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-ink hover:border-emeraldTrust hover:text-emeraldTrust focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/></svg></button>
      <button type="button" data-copy-today="YouTube" data-url="{{ $shareUrl }}" aria-label="Copy link for YouTube" title="Copy link for YouTube" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-ink hover:border-emeraldTrust hover:text-emeraldTrust focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5a2.7 2.7 0 0 0-1.9 1.9A28 28 0 0 0 2 12a28 28 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9A28 28 0 0 0 22 12a28 28 0 0 0-.4-4.8ZM10 15.2V8.8l5.2 3.2-5.2 3.2Z"/></svg></button>
    </div>
    <p class="mt-3 text-xs text-muted">Instagram and YouTube icons copy the link for you to paste where supported.</p>
    <p id="share-today-status" role="status" aria-live="polite" class="mt-2 text-sm text-muted"></p>
  </details>
  <div class="leading-8 whitespace-pre-wrap break-words">{{ $review->article }}</div>
  <section class="mt-12 border-t border-borderline pt-8">
    <h2 class="font-serif text-2xl mb-4">How we tested</h2>
    <p class="whitespace-pre-wrap break-words">{{ $review->test_method }}</p>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Example input</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_input }}</pre></details>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Observed output</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_output }}</pre></details>
  </section>
</article>
@endsection

@push('scripts')
  <script src="{{ asset('js/today-share.js') }}" defer></script>
@endpush
