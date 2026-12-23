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
  <section aria-labelledby="browse-trials-heading" class="mb-8 rounded-2xl border border-borderline bg-white p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 id="browse-trials-heading" class="text-sm font-semibold text-ink">Browse by date</h2>
        <p class="mt-1 text-sm text-muted">@if ($selectedDate)<time datetime="{{ $selectedDate }}">{{ $activeDate->format('F j, Y') }}</time>@else Showing trials from all days @endif</p>
      </div>
      <nav aria-label="Trial date views" class="flex items-center gap-2">
        <a href="{{ route('today.index', ['date' => $today]) }}" @if ($selectedDate === $today) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold {{ $selectedDate === $today ? 'bg-ink text-paper' : 'text-ink hover:bg-paper' }}">Today</a>
        <a href="{{ route('today.index') }}" @if (! $selectedDate) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold {{ ! $selectedDate ? 'bg-ink text-paper' : 'text-ink hover:bg-paper' }}">All days</a>
      </nav>
    </div>
    <div class="mt-4 flex flex-wrap items-end gap-3 border-t border-borderline pt-4">
      <form method="GET" action="{{ route('today.index') }}" class="flex flex-wrap items-end gap-2">
        <div>
          <label for="trial-date" class="mb-1 block text-xs font-medium text-muted">Choose a date</label>
          <input id="trial-date" name="date" type="date" value="{{ $selectedDate ?? $today }}" max="{{ $today }}" required class="min-h-11 rounded-lg border border-borderline bg-white px-3 text-sm text-ink focus-visible:outline-emeraldTrust">
        </div>
        <button type="submit" class="min-h-11 rounded-lg bg-ink px-4 text-sm font-semibold text-paper hover:bg-emeraldTrust focus-visible:outline-emeraldTrust">View day</button>
      </form>
      @if ($selectedDate)
        <nav aria-label="Browse trials by day" class="flex items-center gap-2 sm:ml-auto">
          <a href="{{ route('today.index', ['date' => $previousDate]) }}" aria-label="Previous day" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-3 text-sm font-medium text-ink hover:border-emeraldTrust focus-visible:outline-emeraldTrust">← Previous</a>
          @if ($nextDate <= $today)
            <a href="{{ route('today.index', ['date' => $nextDate]) }}" aria-label="Next day" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-3 text-sm font-medium text-ink hover:border-emeraldTrust focus-visible:outline-emeraldTrust">Next →</a>
          @else
            <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-lg border border-borderline px-3 text-sm text-muted/50">Next →</span>
          @endif
        </nav>
      @endif
    </div>
  </section>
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
