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
  @if (! $review->matchesSource($review->skill ?? $review->prompt))
    <p class="mb-8 rounded-xl border border-amber-200 bg-amberNote p-4 text-sm">Earlier version tested. The current catalog source differs from the version used in this trial.</p>
  @endif
  @include('layouts.partials.share', ['shareUrl' => route('today.show', $review), 'shareTitle' => $review->title])
  <div class="leading-8 whitespace-pre-wrap break-words">{{ $review->article }}</div>
  <section class="mt-12 border-t border-borderline pt-8">
    <h2 class="font-serif text-2xl mb-4">How we tested</h2>
    <p class="whitespace-pre-wrap break-words">{{ $review->test_method }}</p>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Example input</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_input }}</pre></details>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Observed output</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_output }}</pre></details>
  </section>
</article>
@endsection
