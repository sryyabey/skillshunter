@extends('layouts.public')
@php
  $page = $reviews->currentPage();
  $canonical = $page > 1 ? route('today.index', ['page' => $page]) : route('today.index');
  $pageTitle = 'Today: AI Skills and Prompts Tested'.($page > 1 ? ' - Page '.$page : '').' | SkillsHunter';
  $pageDescription = 'Explore practical trials of AI skills and prompts, including the inputs, results and lessons from each test.';
@endphp
@section('title', $pageTitle)
@push('meta')
  <meta name="description" content="{{ $pageDescription }}">
  <link rel="canonical" href="{{ $canonical }}">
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
  <div class="grid md:grid-cols-2 gap-5">
    @forelse ($reviews as $review)
      <article class="rounded-2xl border border-borderline bg-white p-6 flex flex-col">
        <p class="text-xs font-mono uppercase text-emeraldTrust mb-4">{{ $review->review_date->format('F j, Y') }} · {{ $review->kind }}</p>
        <h2 class="font-serif text-2xl mb-3"><a href="{{ route('today.show', $review) }}">{{ $review->title }}</a></h2>
        <p class="text-muted text-sm leading-relaxed mb-5">{{ $review->summary }}</p>
        <a class="mt-auto text-sm font-semibold text-emeraldTrust" href="{{ route('today.show', $review) }}">Read the trial →</a>
      </article>
    @empty
      <p class="text-muted">No trials have been published yet. Check back soon.</p>
    @endforelse
  </div>
  <div class="mt-8">{{ $reviews->links() }}</div>
</div>
@endsection
