@extends('layouts.public')
@section('title', $review->title.' | Today | SkillsHunter')
@push('meta')
  <meta name="description" content="{{ $review->summary }}">
  <link rel="canonical" href="{{ route('today.show', $review) }}">
  <meta property="og:type" content="article">
  <meta property="og:site_name" content="SkillsHunter">
  <meta property="og:title" content="{{ $review->title }}">
  <meta property="og:description" content="{{ $review->summary }}">
  <meta property="og:url" content="{{ route('today.show', $review) }}">
  <meta name="twitter:card" content="summary">
@endpush
@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
  <a href="{{ route('today.index') }}" class="text-sm text-emeraldTrust">← All daily trials</a>
  <p class="text-xs font-mono uppercase text-emeraldTrust mt-8 mb-4">{{ $review->review_date->format('F j, Y') }} · {{ $review->kind }}</p>
  <h1 class="font-serif text-4xl sm:text-5xl mb-5">{{ $review->title }}</h1>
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
  <details class="mb-8 rounded-xl border border-borderline bg-white p-4">
    <summary class="min-h-11 cursor-pointer flex items-center text-sm font-semibold text-ink">Share article</summary>
    <div class="flex flex-wrap gap-2 pt-2" aria-label="Share options">
      @foreach ($shareLinks as $platform => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-4 text-sm font-medium hover:border-emeraldTrust">{{ $platform }} <span class="sr-only">(opens in a new tab)</span></a>
      @endforeach
      <button type="button" id="share-today" data-title="{{ $review->title }}" data-url="{{ $shareUrl }}" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-4 text-sm font-medium hover:border-emeraldTrust">More options</button>
      <button type="button" data-copy-today="Instagram" data-url="{{ $shareUrl }}" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-4 text-sm font-medium hover:border-emeraldTrust">Copy link for Instagram</button>
      <button type="button" data-copy-today="YouTube" data-url="{{ $shareUrl }}" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-4 text-sm font-medium hover:border-emeraldTrust">Copy link for YouTube</button>
    </div>
    <p class="mt-3 text-xs text-muted">For Instagram and YouTube, copy the link and add it to your post or profile where supported.</p>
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
