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
@include('layouts.partials.catalog-status')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 pt-16 pb-12">
  <p class="text-xs font-mono text-emeraldTrust mb-4">TODAY · THE DAILY LAB</p>
  <h1 class="font-serif text-4xl sm:text-5xl mb-4">Skills and prompts, put to the test</h1>
  <p class="text-muted max-w-2xl leading-relaxed mb-10">Every day, we try skills and prompts from the SkillsHunter library and share what we did, what happened, and what we learned.</p>
  <section aria-label="Browse trials by date" class="mb-8 overflow-x-auto rounded-xl border border-borderline bg-white p-2">
    <div class="flex w-max min-w-full items-center gap-2">
      <nav aria-label="Trial date views" class="flex shrink-0 items-center gap-1">
        <a href="{{ route('today.index', ['date' => $today]) }}" @if ($selectedDate === $today) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold {{ $selectedDate === $today ? 'bg-ink text-paper' : 'text-ink hover:bg-paper' }}">Today</a>
        <a href="{{ route('today.index') }}" @if (! $selectedDate) aria-current="page" @endif class="inline-flex min-h-11 items-center whitespace-nowrap rounded-lg px-3 text-sm font-semibold {{ ! $selectedDate ? 'bg-ink text-paper' : 'text-ink hover:bg-paper' }}">All days</a>
      </nav>
      <form method="GET" action="{{ route('today.index') }}" class="flex shrink-0 items-center gap-2">
        <label for="trial-date" class="sr-only">Choose a date</label>
        <input id="trial-date" name="date" type="date" value="{{ $selectedDate ?? $today }}" max="{{ $today }}" required class="min-h-11 rounded-lg border border-borderline bg-white px-2 text-sm text-ink focus-visible:outline-emeraldTrust">
        <button type="submit" class="min-h-11 rounded-lg bg-ink px-3 text-sm font-semibold text-paper hover:bg-emeraldTrust focus-visible:outline-emeraldTrust">Go</button>
      </form>
      @if ($selectedDate)
        <time datetime="{{ $selectedDate }}" class="sr-only">{{ $activeDate->format('F j, Y') }}</time>
        <nav aria-label="Browse trials by day" class="ml-auto flex shrink-0 items-center gap-1">
          <a href="{{ route('today.index', ['date' => $previousDate]) }}" aria-label="Previous day" class="inline-flex size-11 items-center justify-center rounded-lg border border-borderline text-lg text-ink hover:border-emeraldTrust focus-visible:outline-emeraldTrust">←</a>
          @if ($nextDate <= $today)
            <a href="{{ route('today.index', ['date' => $nextDate]) }}" aria-label="Next day" class="inline-flex size-11 items-center justify-center rounded-lg border border-borderline text-lg text-ink hover:border-emeraldTrust focus-visible:outline-emeraldTrust">→</a>
          @else
            <span aria-label="No later day available" aria-disabled="true" class="inline-flex size-11 items-center justify-center rounded-lg border border-borderline text-lg text-muted/50">→</span>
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
