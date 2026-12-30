@extends('layouts.public')

@php
  $pageDescription = 'Find AI agent skills by topic, read original SKILL.md instructions, and share what worked in your workflow.';
  $categoryName = $categories->firstWhere('slug', $category)?->name;
  $page = $skills->currentPage();
  if ($search !== '') {
    $pageDescription = 'Browse AI skills matching '.$search.' and explore their instructions and community reviews.';
  } elseif ($categoryName) {
    $pageDescription = 'Explore '.$categoryName.' AI skills, read their original instructions, and discover community reviews on SkillsHunter.';
  }
  if ($page > 1) {
    $pageDescription .= ' Page '.$page.'.';
  }
  $canonicalUrl = route('welcome', array_filter([
    'q' => $search,
    'category' => $category,
    'page' => $skills->currentPage() > 1 ? $skills->currentPage() : null,
  ], fn ($value) => filled($value)));
@endphp

@section('title', $pageTitle)

@push('meta')
  <meta name="description" content="{{ $pageDescription }}">
  @if ($search !== '' || ($skills->isEmpty() && ($category !== '' || $page > 1)))
    <meta name="robots" content="noindex, follow">
  @endif
  <link rel="canonical" href="{{ $canonicalUrl }}">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $pageDescription }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta name="google-site-verification" content="CoBJLXA_fglP9V5yZuou4Ai-DAyBYPXONxZjgvPmhis" />
  <meta name="msvalidate.01" content="1E0964A4D78B8E6E8C8CCDCA6D91EEF7" />
@endpush

@section('status-message')
<span data-status-rotator>
  <span data-status-item>{{ $catalogStatusMessage }}</span>
  <span data-status-item hidden>Discover AI skills for your workflow.</span>
  <span data-status-item hidden>Explore reusable prompts for everyday tasks.</span>
  <span data-status-item hidden>Compare use cases and check requirements.</span>
  <span data-status-item hidden>Open the original source before using a skill.</span>
  <span data-status-item hidden>Share your experience with the community.</span>
</span>
<a href="https://www.reddit.com/r/SkillsHunter/" class="ml-2 font-semibold text-emeraldTrust underline underline-offset-2">Join us on Reddit</a>
@endsection

@push('scripts')
  <script src="{{ asset('js/status-rotator.js') }}" defer></script>
@endpush

@section('status-meta')
{{ $publishedCount }} PUBLISHED SKILLS
@endsection

@section('navigation')
        @if ($feed->isNotEmpty())
        <a href="#community-feed" class="hover:text-emeraldTrust transition-colors">Latest Reviews</a>
        @endif
@endsection

@section('header-actions')
<a href="#suggest-skill" class="text-sm font-medium text-ink hover:text-emeraldTrust px-3 py-1.5 transition-colors">+ Suggest a Skill</a>
@endsection

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6">@include('catalog.form-feedback')</div>
  <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-7 pb-6 sm:pt-12 sm:pb-10 border-b border-borderline">
    <div class="max-w-3xl">
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-borderline bg-white text-xs font-medium text-emeraldTrust mb-4 sm:mb-5">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Independent AI Skill & Workflow Library
      </div>
      <h1 class="font-serif text-3xl sm:text-5xl font-medium tracking-tight text-ink leading-[1.12] mb-3 sm:mb-4">
        Find AI skills for <span class="italic text-emeraldTrust">your workflow</span>.
      </h1>
      <p class="text-sm sm:text-lg text-muted leading-relaxed mb-5 sm:mb-8">
        Browse agent skills, compare use cases, and open the original source. Share your results after trying a skill.
      </p>
      <search>
        <form id="catalog-search" action="{{ route('welcome') }}" method="GET" aria-labelledby="searchLabel" class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 sm:flex sm:items-end">
          <div class="col-span-2 min-w-0 sm:flex-1">
            <label id="searchLabel" for="searchInput" class="mb-1 block text-sm font-medium text-ink">Search skills</label>
            <div class="relative">
              <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              <input id="searchInput" name="q" value="{{ $search }}" maxlength="100" type="search" enterkeyhint="search"
                autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="What do you want to do?"
                class="h-12 w-full rounded-xl border border-borderline bg-white pl-10 pr-4 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-emeraldTrust">
            </div>
          </div>
          <div class="min-w-0 sm:max-w-[40%]">
            <label for="categoryFilter" class="mb-1 block text-sm font-medium text-ink">Category</label>
            <select id="categoryFilter" name="category" class="h-12 w-full rounded-xl border border-borderline bg-white px-4 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-emeraldTrust">
              <option value="">All Categories</option>
              @foreach ($categories as $option)
                <option value="{{ $option->slug }}" @selected($option->slug === $category)>{{ $option->name }}</option>
              @endforeach
            </select>
          </div>
          <button type="submit" class="h-12 self-end rounded-xl bg-ink px-5 text-base text-paper focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust">Search</button>
        </form>
        @if ($suggestedSearches !== [])
        <ul aria-label="Suggested searches" class="mt-4 hidden sm:flex flex-wrap gap-2">
          @foreach ($suggestedSearches as $term => $label)
            <li><a data-catalog-link href="{{ route('welcome', ['q' => $term]) }}" class="inline-flex min-h-12 items-center rounded-full border border-borderline bg-white px-3 text-sm text-ink hover:border-emeraldTrust hover:text-emeraldTrust">{{ $label }}</a></li>
          @endforeach
        </ul>
        @endif
        <p id="catalog-search-status" role="status" class="sr-only"></p>
      </search>
      @if ($categories->contains(fn ($item) => $item->published_skills_count > 0))
        <nav aria-label="Browse skill categories" class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
          <span class="text-muted">Browse by category:</span>
          @foreach ($categories as $option)
            @if ($option->published_skills_count > 0)
              <a href="{{ route('welcome', ['category' => $option->slug]) }}" class="text-emeraldTrust underline underline-offset-4">{{ $option->name }}</a>
            @endif
          @endforeach
        </nav>
      @endif
    </div>
  </section>
  <section aria-labelledby="prompt-library-heading" class="max-w-6xl mx-auto px-4 sm:px-6 pt-5 sm:pt-8">
    <div class="rounded-2xl border border-borderline bg-[#F3F1EC] px-4 py-3 sm:px-6 sm:py-4 flex items-center gap-3 sm:gap-6 justify-between">
      <div class="min-w-0">
        <h2 id="prompt-library-heading" class="font-serif text-lg sm:text-2xl text-ink">Explore the prompt library</h2>
        <p class="hidden sm:block text-sm text-muted mt-1">Ready-to-use prompts for writing, images, data and more.</p>
      </div>
      <a href="{{ route('prompts.index') }}" class="inline-flex shrink-0 min-h-11 items-center justify-center rounded-xl bg-emeraldTrust px-4 text-sm font-semibold text-white hover:bg-ink">Explore <span class="hidden sm:inline ml-1">prompts</span><span aria-hidden="true" class="ml-2">→</span></a>
    </div>
  </section>
  <div id="skill-directory" class="mx-auto max-w-6xl scroll-mt-24 px-4 py-6 sm:py-10 sm:px-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
      <div id="catalog-results" class="lg:col-span-8 space-y-6">
        @include('catalog.results')
      </div>
      <aside class="lg:col-span-4 space-y-8">
        @if ($feed->isNotEmpty())
        <div id="community-feed" class="grid gap-4 bg-white border border-borderline rounded-2xl p-5 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
          <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <h3 class="font-serif text-lg font-medium text-ink">Latest Field Reports</h3>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-mono text-emeraldTrust bg-emeraldTrust/10 px-2 py-0.5 rounded-full">
              <span class="w-1.5 h-1.5 rounded-full bg-emeraldTrust animate-pulse"></span> COMMUNITY FEED
            </span>
          </div>

          <div class="space-y-4 divide-y divide-borderline">
            @foreach ($feed as $review)
              <article class="pt-3 first:pt-0 text-xs">
                <div class="flex justify-between gap-2">
                  <strong>{{ $review->author }}</strong>
                  <span class="text-muted">{{ $review->created_at->diffForHumans() }}</span>
                </div>
                <a class="text-emeraldTrust" href="{{ route('detail', $review->skill->slug) }}#reviews">{{ $review->skill->title }}</a>
                <p class="mt-1 text-muted">{{ $review->body }}</p>
              </article>
            @endforeach
          </div>

        </div>
        @endif
        <div id="editorial-standards" class="bg-[#F3F1EC] border border-borderline rounded-2xl p-5">
          <h4 class="font-serif text-base font-semibold text-ink mb-2">How We List Skills</h4>
          <ul class="space-y-2.5 text-xs text-muted leading-relaxed">
            <li class="flex items-start gap-2">
              <span class="text-emeraldTrust font-bold">✓</span>
              <span>FinderAI discovers public skill sources and checks them against existing records.</span>
            </li>
            <li class="flex items-start gap-2">
              <span class="text-emeraldTrust font-bold">✓</span>
              <span>ControllerAI reviews new drafts and their source material. Publication requires separate editorial approval.</span>
            </li>
            <li class="flex items-start gap-2">
              <span class="text-emeraldTrust font-bold">✓</span>
              <span>Readers can submit first-hand results. Reviews appear after moderation.</span>
            </li>
          </ul>
          <a href="{{ route('how-we-list-skills') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-emeraldTrust underline underline-offset-4">Read our full listing process</a>
        </div>

      </aside>
    </div>
  </div>
  <section class="max-w-6xl mx-auto px-4 sm:px-6 pb-12 grid gap-6 md:grid-cols-2">
    <div id="suggest-skill" class="bg-white border border-borderline rounded-2xl p-6 scroll-mt-20">
      <h2 id="suggest-heading" class="font-serif text-2xl mb-3">Suggest a Skill</h2>
      @if (session('status'))
        <p role="status" class="mb-3 rounded-lg bg-emeraldTrust/10 px-3 py-2 text-sm text-emeraldTrust">{{ session('status') }}</p>
      @endif
      @if ($errors->any())
        <div role="alert" class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">
          <p>Please check your suggestion:</p>
          <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      <form method="POST" action="{{ route('suggestions.store') }}" aria-labelledby="suggest-heading" class="grid gap-3">
        @csrf
        <label for="suggest-title">Skill title</label>
        <input id="suggest-title" name="title" value="{{ old('title') }}" required maxlength="160" class="px-3 py-2 border border-borderline rounded-lg">
        <label for="suggest-author">Your name</label>
        <input id="suggest-author" name="author" value="{{ old('author') }}" required maxlength="100" class="px-3 py-2 border border-borderline rounded-lg">
        <label for="suggest-email">Email address (optional)</label>
        <input id="suggest-email" name="notification_email" type="email" autocomplete="email" value="{{ old('notification_email') }}" maxlength="255" class="px-3 py-2 border border-borderline rounded-lg">
        <p class="text-xs text-muted">We’ll email you if your suggested skill is published.</p>
        <label for="suggest-github">GitHub repository, folder or SKILL.md link</label>
        <input id="suggest-github" name="github_url" type="url" value="{{ old('github_url') }}" required maxlength="2048" placeholder="https://github.com/owner/repository" class="px-3 py-2 border border-borderline rounded-lg">
        <p class="text-xs text-muted">Use a public GitHub repository, folder, or direct SKILL.md link. If it contains multiple skills, we may ask for a direct file link. For branch names containing slashes, use a commit permalink.</p>
        <label for="suggest-body">What should this skill help with?</label>
        <textarea id="suggest-body" name="body" required maxlength="3000" rows="3" class="px-3 py-2 border border-borderline rounded-lg">{{ old('body') }}</textarea>
        <p class="text-xs text-muted">We use your submission to evaluate the suggested skill. See the <a class="text-emeraldTrust underline" href="{{ route('privacy') }}">Privacy Notice</a>.</p>
        <button class="justify-self-start px-4 py-2 bg-ink text-paper rounded-lg">Submit Suggestion</button>
      </form>
    </div>
  </section>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/catalog-search.js') }}"></script>
@endpush
