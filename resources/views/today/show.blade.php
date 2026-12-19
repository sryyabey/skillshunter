@extends('layouts.public')
@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
  <a href="{{ route('today.index') }}" class="text-sm text-emeraldTrust">← All daily trials</a>
  <p class="text-xs font-mono uppercase text-emeraldTrust mt-8 mb-4">{{ $review->review_date->format('F j, Y') }} · {{ $review->kind }}</p>
  <h1 class="font-serif text-4xl sm:text-5xl mb-5">{{ $review->title }}</h1>
  <p class="text-lg text-muted leading-relaxed mb-8">{{ $review->summary }}</p>
  <p class="text-sm border-y border-borderline py-4 mb-8">Tested with {{ $review->model }} · <a class="text-emeraldTrust underline" href="{{ $review->skill ? route('detail', $review->skill->slug) : route('prompts.show', $review->prompt->slug) }}">View the original {{ $review->kind }}</a></p>
  <div class="leading-8 whitespace-pre-wrap break-words">{{ $review->article }}</div>
  <section class="mt-12 border-t border-borderline pt-8">
    <h2 class="font-serif text-2xl mb-4">How we tested</h2>
    <p class="whitespace-pre-wrap break-words">{{ $review->test_method }}</p>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Example input</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_input }}</pre></details>
    <details class="mt-6"><summary class="cursor-pointer font-semibold">Observed output</summary><pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $review->test_output }}</pre></details>
  </section>
</article>
@endsection
