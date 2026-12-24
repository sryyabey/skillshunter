@extends('layouts.public')
@section('title', 'Task guides — SkillsHunter')
@push('meta')
<meta name="description" content="Choose a prompt or skill for your task, compare requirements and inspect recorded results.">
<link rel="canonical" href="{{ route('tasks.index') }}">
@endpush
@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
  <header><p class="text-sm text-emeraldTrust mb-3">START WITH A TASK</p><h1 class="font-serif text-4xl sm:text-5xl mb-4">What do you want to get done?</h1><p class="text-muted">Choose a workflow, see what it needs, and try it with your own AI tool.</p></header>
  <div class="grid sm:grid-cols-2 gap-6">
    @forelse ($guides as $guide)
      <article class="rounded-2xl border border-borderline bg-white p-6 space-y-4"><h2 class="font-serif text-2xl"><a href="{{ route('tasks.show', $guide->slug) }}" class="text-emeraldTrust underline">{{ $guide->title }}</a></h2><p class="text-sm text-muted">{{ $guide->summary }}</p></article>
    @empty
      <p class="text-muted">Task guides are being prepared. <a class="text-emeraldTrust underline" href="{{ route('today.index') }}">Explore published trials</a> in the meantime.</p>
    @endforelse
  </div>
</div>
@endsection
