@extends('layouts.public')
@php
  $page = $reviews->currentPage();
  $canonical = route('today.index', array_filter(['date' => $selectedDate, 'page' => $page > 1 ? $page : null]));
  $pageTitle = 'Today: AI Skills and Prompts Tested'.($page > 1 ? ' - Page '.$page : '').' | SkillsHunter';
  $pageDescription = 'Explore practical trials of AI skills and prompts, including the inputs, results and lessons from each test.';
  if ($page > 1) {
    $pageDescription .= ' Page '.$page.'.';
  }
  $activeDate = \Illuminate\Support\Carbon::parse($selectedDate ?? $today);
  $previousDate = $activeDate->copy()->subDay()->toDateString();
  $nextDate = $activeDate->copy()->addDay()->toDateString();
@endphp
@section('title', $pageTitle)
@push('meta')
  <meta name="description" content="{{ $pageDescription }}">
  <link rel="canonical" href="{{ $canonical }}">
  @if ($selectedDate)<meta name="robots" content="noindex, follow">@endif
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="SkillsHunter">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $pageDescription }}">
  <meta property="og:url" content="{{ $canonical }}">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="{{ $pageTitle }}">
  <meta name="twitter:description" content="{{ $pageDescription }}">
@endpush
@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-12">
  <p class="text-xs font-mono text-emeraldTrust mb-4">TODAY · THE DAILY LAB</p>
  <h1 class="font-serif text-4xl sm:text-5xl mb-4">Skills and prompts, put to the test</h1>
  <p class="text-muted max-w-2xl leading-relaxed mb-10">Every day, we try skills and prompts from the SkillsHunter library and share what we did, what happened, and what we learned.</p>
  <nav aria-label="Browse trials by day" class="mb-8 flex flex-wrap items-center gap-3">
    <a href="{{ route('today.index', ['date' => $previousDate]) }}" aria-label="Previous day" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-lg hover:border-emeraldTrust focus-visible:outline-emeraldTrust">←</a>
    <span class="min-w-36 text-center text-sm font-medium">
      @if ($selectedDate)<time datetime="{{ $selectedDate }}">{{ $activeDate->format('F j, Y') }}</time>@else All days @endif
    </span>
    @if ($selectedDate && $nextDate <= $today)
      <a href="{{ route('today.index', ['date' => $nextDate]) }}" aria-label="Next day" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-white text-lg hover:border-emeraldTrust focus-visible:outline-emeraldTrust">→</a>
    @else
      <span aria-label="No later day available" class="inline-flex size-11 items-center justify-center rounded-full border border-borderline bg-paper text-lg text-muted/40">→</span>
    @endif
    <a href="{{ route('today.index') }}" @if (! $selectedDate) aria-current="page" @endif class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-emeraldTrust">Show all</a>
  </nav>
  <div class="grid md:grid-cols-2 gap-5">
    @forelse ($reviews as $review)
      <article class="rounded-2xl border border-borderline bg-white p-6 flex flex-col">
        <p class="text-xs font-mono uppercase text-emeraldTrust mb-4">{{ $review->review_date->format('F j, Y') }} · {{ $review->kind }}</p>
        <h2 class="font-serif text-2xl mb-3"><a href="{{ route('today.show', $review) }}">{{ $review->title }}</a></h2>
        <p class="text-muted text-sm leading-relaxed mb-5">{{ $review->summary }}</p>
        <a class="mt-auto text-sm font-semibold text-emeraldTrust" href="{{ route('today.show', $review) }}">Read the trial →</a>
      </article>
    @empty
      <p class="text-muted">{{ $selectedDate ? 'No trials were published for this day. Choose another day or show all.' : 'No trials have been published yet. Check back soon.' }}</p>
    @endforelse
  </div>
  <div class="mt-8">{{ $reviews->links() }}</div>
</div>
@endsection
