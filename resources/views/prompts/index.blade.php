@extends('layouts.public')

@include('prompts.seo')

@include('layouts.partials.catalog-status')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 pt-16 pb-10 sm:pb-14">
  <section aria-labelledby="prompts-heading" class="max-w-3xl mb-8">
    <p class="text-xs font-mono text-emeraldTrust mb-4">THE PROMPT LIBRARY</p>
    <h1 id="prompts-heading" class="font-serif text-4xl sm:text-5xl tracking-tight mb-4">{{ $categories[$category] ?? 'AI Prompt Library' }}</h1>
    <p class="text-muted leading-relaxed">Ready-to-use prompts for building, creating and getting things done. Choose a starting point, adapt it to your task, and use it with your AI tool.</p>
  </section>

  <search>
    <form action="{{ route('prompts.index') }}" method="GET" class="grid sm:grid-cols-12 gap-3 rounded-2xl border border-borderline bg-white p-5">
      <div class="sm:col-span-7">
        <label for="prompt-search" class="block text-sm font-medium mb-2">Search prompts</label>
        <input id="prompt-search" name="q" type="search" value="{{ $search }}" maxlength="200" placeholder="What do you want to create?" class="min-h-12 w-full rounded-xl border border-borderline bg-paper px-4 text-base focus-visible:outline-emeraldTrust">
      </div>
      <div class="sm:col-span-3">
        <label for="prompt-category" class="block text-sm font-medium mb-2">Category</label>
        <select id="prompt-category" name="category" class="min-h-12 w-full rounded-xl border border-borderline bg-paper px-3 text-base focus-visible:outline-emeraldTrust">
          <option value="">All categories</option>
          @foreach ($categories as $key => $label)
            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit" class="sm:col-span-2 sm:self-end min-h-12 rounded-xl bg-ink px-5 text-paper hover:bg-emeraldTrust">Search</button>
    </form>
  </search>

  <nav aria-label="Prompt categories" class="flex flex-wrap gap-2 mt-5 mb-10">
    <a href="{{ route('prompts.index', array_filter(['q' => $search], fn ($value) => $value !== '')) }}" @if ($category === '') aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-full border border-borderline px-4 text-sm {{ $category === '' ? 'bg-ink text-paper' : 'bg-white hover:border-emeraldTrust' }}">All prompts <span class="ml-2 font-mono text-xs">{{ $categoryCounts->sum() }}</span></a>
    @foreach ($categories as $key => $label)
      <a href="{{ route('prompts.index', array_filter(['q' => $search, 'category' => $key], fn ($value) => $value !== '')) }}" @if ($category === $key) aria-current="page" @endif class="inline-flex min-h-11 items-center rounded-full border border-borderline px-4 text-sm {{ $category === $key ? 'bg-emeraldTrust text-white' : 'bg-white hover:border-emeraldTrust' }}">{{ $label }} <span class="ml-2 font-mono text-xs">{{ $categoryCounts[$key] ?? 0 }}</span></a>
    @endforeach
  </nav>

  <section aria-labelledby="results-heading">
    <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-borderline pb-4 mb-6">
      <h2 id="results-heading" class="font-serif text-2xl">{{ $search !== '' ? 'Results for “'.$search.'”' : ($categories[$category] ?? 'Explore the library') }}</h2>
      <p class="text-xs font-mono text-muted">{{ $prompts->total() }} {{ $prompts->total() === 1 ? 'PROMPT' : 'PROMPTS' }}</p>
    </div>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
      @forelse ($prompts as $prompt)
        <article class="min-w-0 rounded-2xl border border-borderline bg-white p-6 flex flex-col hover:border-emeraldTrust transition-colors">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-5">
            <span class="rounded-md bg-[#F3F1EC] px-2.5 py-1">{{ $categories[$prompt->category] }}</span>
            <span class="font-mono text-muted uppercase">{{ $prompt->language }}</span>
          </div>
          <h3 class="font-serif text-2xl leading-snug mb-3 break-words"><a href="{{ route('prompts.show', $prompt->slug) }}" class="hover:text-emeraldTrust">{{ $prompt->title }}</a></h3>
          <p class="text-sm text-muted leading-relaxed mb-5">{{ \Illuminate\Support\Str::limit($prompt->summary, 200) }}</p>
          @if ($prompt->compatible_tools)
            <p class="text-xs text-muted mb-4">Tools: {{ implode(', ', $prompt->compatible_tools) }}</p>
          @endif
          <div class="mt-auto border-t border-borderline pt-4 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-muted">{{ count($prompt->variables ?? []) }} {{ count($prompt->variables ?? []) === 1 ? 'variable' : 'variables' }}</span>
            <a href="{{ route('prompts.show', $prompt->slug) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-emeraldTrust">Open prompt <span aria-hidden="true" class="ml-2">→</span></a>
          </div>
        </article>
      @empty
        <div class="md:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-borderline bg-white px-6 py-14 text-center">
          <h3 class="font-serif text-2xl mb-3">{{ $search !== '' || $category !== '' ? 'No prompts match yet.' : 'The library is getting ready.' }}</h3>
          <p class="text-sm text-muted mb-5">{{ $search !== '' || $category !== '' ? 'Try another search or explore all categories.' : 'Prompts appear here after review and editorial publication. Check back soon.' }}</p>
          <a href="{{ route('prompts.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-emeraldTrust">{{ $search !== '' || $category !== '' ? 'Clear filters' : 'Refresh library' }}</a>
        </div>
      @endforelse
    </div>
    <div class="mt-8">{{ $prompts->links('pagination::tailwind') }}</div>
  </section>
  <p class="mt-10 text-xs text-muted leading-relaxed">Published prompts receive quality and risk reviews plus editorial approval. Reviews do not guarantee accuracy, safety or results. Check the output before using it.</p>
</div>
@endsection
