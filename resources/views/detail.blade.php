@extends('layouts.public')

@php
  $hasSource = filled($skill->source_url);
  $sourceUrl = $hasSource && \Illuminate\Support\Str::isUrl($skill->source_url, ['http', 'https']) ? $skill->source_url : null;
  $instructions = $skill->publicInstructions();
  $pageTitle = $skill->seo_title ?: $skill->title.' — skillshunter.net';
  $pageDescription = $skill->seo_description ?: \Illuminate\Support\Str::limit($skill->summary, 170);
  $canonicalUrl = route('detail', $skill->slug);
  $editorNote = trim($skill->editor_note ?? '');
  $showEditorNote = $editorNote !== '' && $editorNote !== trim($skill->summary);
  $breadcrumbs = [
    ['name' => 'Home', 'url' => route('welcome')],
    ['name' => $skill->category->name, 'url' => route('welcome', ['category' => $skill->category->slug])],
    ['name' => $skill->title, 'url' => $canonicalUrl],
  ];
  $schema = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => array_map(fn ($item, $index) => [
      '@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url'],
    ], $breadcrumbs, array_keys($breadcrumbs)),
  ];
@endphp

@section('title')
{{ $pageTitle }}
@endsection

@push('meta')
  <meta name="description" content="{{ $pageDescription }}">
  <link rel="canonical" href="{{ $canonicalUrl }}">
  <link rel="alternate" type="application/json" href="{{ route('api.public.v1.skills.show', $skill->slug) }}" title="Skill JSON">
  <link rel="alternate" type="text/markdown" href="{{ route('skills.markdown', $skill->slug) }}" title="Skill Markdown">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $pageDescription }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta property="og:image" content="{{ asset('images/skills-share.png') }}">
  <meta property="og:image:alt" content="SkillsHunter Skills: discover useful AI skills">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $pageTitle }}">
  <meta name="twitter:description" content="{{ $pageDescription }}">
  <meta name="twitter:image" content="{{ asset('images/skills-share.png') }}">
  <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
@endpush

@push('meta')
  @if (filled($formattedSource))
    <style>
      .skill-markdown > * + * { margin-block-start: 1rem; }
      .skill-markdown :is(h3, h4, h5, h6) { font-family: Newsreader, Georgia, serif; font-size: 1.25rem; font-weight: 600; line-height: 1.25; }
      .skill-markdown :is(ul, ol) { padding-inline-start: 1.5rem; }
      .skill-markdown ul { list-style: disc; }
      .skill-markdown ol { list-style: decimal; }
      .skill-markdown li + li { margin-block-start: .25rem; }
      .skill-markdown li > :is(ul, ol) { margin-block: .25rem; }
      .skill-markdown a { color: #0F5C4C; text-decoration: underline; }
      .skill-markdown pre { background: #F3F1EC; border-radius: .5rem; padding: .75rem; white-space: pre-wrap; }
      .skill-markdown :not(pre) > code { background: #F3F1EC; border-radius: .25rem; padding-inline: .25rem; }
      .skill-markdown blockquote { border-inline-start: .1875rem solid #E5E2DC; padding-inline-start: .75rem; }
      .skill-markdown table { border-collapse: collapse; table-layout: fixed; width: 100%; }
      .skill-markdown :is(th, td) { border: 1px solid #E5E2DC; padding: .5rem; text-align: start; vertical-align: top; }
      .skill-markdown th { background: #F3F1EC; }
    </style>
  @endif
@endpush

@section('status-message')
{{ $skill->verified_at ? 'Approved catalog listing' : 'AI skill directory' }}
@endsection

@section('status-meta')
SKILL #{{ $skill->id }} @if ($skill->version) • VERSION {{ $skill->version }} @endif
@endsection

@section('navigation')
<a href="{{ route('welcome') }}" class="hover:text-emeraldTrust transition-colors">← All Skills</a>
        <a href="#system-instructions" class="hover:text-emeraldTrust transition-colors">System Instructions</a>
        <a href="#riskai-report" class="hover:text-emeraldTrust transition-colors">RiskAI Report</a>
        <a href="#reviews" class="hover:text-emeraldTrust transition-colors">Community Reviews @if ($skill->approved_reviews_count) ({{ $skill->approved_reviews_count }}) @endif</a>
@endsection

@section('header-actions')
@include('catalog.compare-button')
<a href="#write-review" class="bg-ink text-paper hover:bg-emeraldTrust text-sm font-medium px-4 py-2 rounded-lg transition-colors shadow-sm">
          Write a Review
        </a>
@endsection

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 pt-4 text-right"><a href="{{ route('skill-removal.create', ['skill' => $skill->slug]) }}" class="text-sm text-muted underline hover:text-emeraldTrust">Request removal</a></div>
<section data-catalog-detail data-record-kind="skill" data-record-id="{{ $skill->id }}" class="max-w-6xl mx-auto px-4 sm:px-6 pt-8 pb-8 border-b border-borderline">
    <div class="flex items-center gap-2 text-xs text-muted mb-5">
      <a href="{{ route('welcome') }}" class="hover:text-ink">Home</a>
      <span>/</span>
      <a href="{{ route('welcome', ['category' => $skill->category->slug]) }}#skill-directory" class="hover:text-ink">{{ $skill->category->name }}</a>
      <span>/</span>
      <span class="text-ink font-medium">{{ $skill->title }}</span>
    </div>

    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
      <div class="max-w-3xl">
        <div class="flex flex-wrap items-center gap-2.5 mb-3">
          @if ($skill->verified_at)
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emeraldTrust/10 text-emeraldTrust text-xs font-semibold">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            Listing Approved
          </span>
          <span class="text-xs font-mono text-muted px-2.5 py-1 rounded-md border border-borderline bg-white">
            Approved on: {{ $skill->verified_at->format('F j, Y') }}
          </span>
          @endif
          @if ($skill->license)
          <span class="text-xs font-mono text-muted px-2.5 py-1 rounded-md border border-borderline bg-white">
            License: {{ $skill->license }}
          </span>
          @endif
          @if ($skill->slug === 'github-anbeime-skill-skills-expert-prompt-migrator-ea51ca137e19' && $skill->source_commit === '7d96c7f464535c90bd6efde99821a9d3446bf0cb')
          <p class="text-xs text-muted">The repository and skill folder state different license terms. Check the <a href="https://github.com/anbeime/skill/blob/7d96c7f464535c90bd6efde99821a9d3446bf0cb/NOTICE" class="underline">repository notice</a> and <a href="https://github.com/anbeime/skill/blob/7d96c7f464535c90bd6efde99821a9d3446bf0cb/skills/expert-prompt-migrator/LICENSE" class="underline">skill license</a> before reuse.</p>
          @endif
        </div>

        <h1 class="font-serif text-3xl sm:text-5xl font-medium tracking-tight text-ink leading-[1.14] mb-4">
          {{ $skill->title }}
        </h1>
        <p class="text-base sm:text-lg text-muted leading-relaxed">
          {{ $skill->summary }}
        </p>
        <div class="mt-6">@include('layouts.partials.share', ['shareUrl' => route('detail', $skill->slug), 'shareTitle' => $skill->title])</div>
      </div>
      <div class="flex flex-wrap items-center gap-x-4 gap-y-2 bg-white border border-borderline rounded-2xl p-4">
        @if ($skill->approved_reviews_count)
          <div class="text-center px-3 border-r border-borderline">
            <div id="heroReviewCount" class="font-serif text-3xl font-semibold text-emeraldTrust">{{ $skill->approved_reviews_count }}</div>
            <div class="text-[11px] font-mono text-muted mt-0.5">REVIEWS</div>
          </div>
        @endif
        <form method="POST" action="{{ route('skills.vote', $skill->slug) }}">
          @csrf
          <button type="submit" class="min-h-12 px-3 rounded-lg border border-borderline text-xs font-semibold hover:border-emeraldTrust hover:text-emeraldTrust focus-visible:outline-2 focus-visible:outline-emeraldTrust transition-colors">
            ▲ Helpful @if ($skill->votes_count) · {{ $skill->votes_count }} @endif
          </button>
        </form>
        <form id="skill-rating" method="POST" action="{{ route('skills.rating.store', $skill->slug) }}"
              aria-labelledby="skill-rating-label" aria-describedby="skill-rating-summary" class="scroll-mt-24">
          @csrf
          <span id="skill-rating-label" class="sr-only">Rate this skill</span>
          <div class="flex flex-wrap">
            @foreach (range(1, 5) as $stars)
              <button type="submit" name="rating" value="{{ $stars }}"
                      aria-label="Rate {{ $stars }} {{ Str::plural('star', $stars) }}{{ (int) $visitorRating === $stars ? ' (your current rating)' : '' }}"
                      @class([
                        'flex min-h-12 min-w-12 cursor-pointer items-center justify-center rounded-lg text-2xl hover:bg-emeraldTrust/10 focus-visible:outline-2 focus-visible:outline-emeraldTrust',
                        'text-emeraldTrust' => $visitorRating >= $stars,
                        'text-muted' => $visitorRating < $stars,
                      ])>
                <span aria-hidden="true">{{ $visitorRating >= $stars ? '★' : '☆' }}</span>
              </button>
            @endforeach
          </div>
          <p id="skill-rating-summary" class="sr-only">
            @if ($ratingSummary->total)
              {{ number_format((float) $ratingSummary->average, 1) }} / 5
              · {{ $ratingSummary->total }} {{ Str::plural('rating', $ratingSummary->total) }}
            @else
              No ratings yet
            @endif
          </p>
          @if (session('ratingStatus'))
            <p role="status" class="text-sm text-emeraldTrust">{{ session('ratingStatus') }}</p>
          @endif
          @error('rating')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
          @enderror
        </form>
      </div>
    </div>
  </section>
  <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
      <div class="lg:col-span-8 min-w-0 space-y-10">
        <section aria-labelledby="decision-heading" class="rounded-2xl border border-emeraldTrust/25 bg-white p-6 space-y-4">
          <h2 id="decision-heading" class="font-serif text-2xl">Is this right for your task?</h2>
          <dl class="space-y-4 text-sm">
            <div><dt class="font-semibold mb-1">What it helps you do</dt><dd class="text-muted">{{ $skill->summary }}</dd></div>
            <div><dt class="font-semibold mb-1">Getting started</dt><dd class="text-muted whitespace-pre-wrap">{{ $decisionSetup ?: 'No source-backed setup excerpt is available here. Check the original source and its companion files before installing.' }}</dd></div>
            <div><dt class="font-semibold mb-1">Limits and unsuitable uses</dt><dd class="text-muted">
              @if ($decisionLimitations)<ul class="list-disc pl-5 space-y-1">@foreach ($decisionLimitations as $limitation)<li>{{ $limitation }}</li>@endforeach</ul>
              @else No source-backed limitations excerpt is available here. This does not mean there are no limitations. @endif
            </dd></div>
          </dl>
          <a href="#observed-trials" class="inline-flex min-h-11 items-center text-sm text-emeraldTrust underline">See recorded trials and version status</a>
        </section>
        @include('catalog.trials', ['record' => $skill])
        @if ($showEditorNote || filled($skill->use_cases))
          <section class="bg-white border border-borderline rounded-2xl p-6 sm:p-7 space-y-4">
            @if ($showEditorNote)
              <h2 class="font-serif text-xl text-ink">Editor's Note</h2>
              <p class="text-sm text-ink/90 leading-relaxed">{{ $editorNote }}</p>
            @endif
            @if (filled($skill->use_cases))
              @if ($showEditorNote)
                <h3 class="font-serif text-lg text-ink">When to Use It</h3>
              @else
                <h2 class="font-serif text-xl text-ink">When to Use It</h2>
              @endif
              <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink/85">
                @foreach ($skill->use_cases as $item)
                  <li>{{ $item }}</li>
                @endforeach
              </ul>
            @endif
          </section>
        @endif
        @if ($sampleInput !== null)
          <section aria-labelledby="sample-prompt-heading" class="bg-white border border-borderline rounded-2xl p-6 space-y-4">
            <h2 id="sample-prompt-heading" class="font-serif text-xl text-ink">Try this prompt</h2>
            <pre class="whitespace-pre-wrap break-words rounded-xl bg-[#F3F1EC] p-4 text-sm"><code>{{ $sampleInput }}</code></pre>
            @if ($sampleOutput !== null)
              <h3 class="font-semibold text-sm">Example output from the source</h3>
              <pre class="whitespace-pre-wrap break-words rounded-xl bg-[#F3F1EC] p-4 text-sm"><code>{{ $sampleOutput }}</code></pre>
            @endif
          </section>
        @endif
        @include('catalog.riskai-report')
        <section id="system-instructions" class="space-y-3">
          <h2 class="font-serif text-2xl font-medium text-ink">{{ $hasSource ? 'SKILL.md' : 'System Instructions' }}</h2>
          @if ($hasSource && $sourceUrl)
            <div class="space-y-1 text-xs">
              <p class="font-semibold text-ink">Source URL</p>
              <a href="{{ $sourceUrl }}" data-catalog-action="catalog_source_open" data-record-kind="skill" data-record-id="{{ $skill->id }}" class="block [overflow-wrap:anywhere] text-emeraldTrust underline underline-offset-4">{{ $sourceUrl }}</a>
              @if ($skill->slug === 'github-vercel-labs-agent-skills-skills-react-best-practices-4d22a63f8b8e')
                <a href="https://github.com/vercel-labs/agent-skills/blob/main/skills/react-best-practices/AGENTS.md" class="inline-block text-emeraldTrust underline underline-offset-4">Read the full rules and code examples</a>
              @elseif ($skill->slug === 'github-vercel-labs-agent-skills-skills-writing-guidelines-689f91e862ca' && str_contains($instructions ?? '', 'https://raw.githubusercontent.com/vercel-labs/writing-guidelines/main/command.md'))
                <a href="https://github.com/vercel-labs/writing-guidelines/blob/main/command.md" class="inline-block text-emeraldTrust underline underline-offset-4">Read the full writing guidelines</a>
              @endif
            </div>
          @endif
          <p class="text-xs text-muted leading-relaxed">
            SkillsHunter provides this listing for informational purposes only. Review the skill’s source, license, and required permissions before use. You are responsible for deciding whether to install or run it.
            <a href="{{ route('terms') }}" class="text-emeraldTrust underline">Terms of Use</a>
          </p>
          @if (filled($instructions))
            <div class="flex flex-wrap items-center gap-2">
              @if (\App\Support\SkillLicensePackage::available($skill))
              <a href="{{ route('skills.package', $skill->slug) }}" data-catalog-action="catalog_download_requested" data-record-kind="skill" data-record-id="{{ $skill->id }}" data-download-format="zip" class="px-3 py-2 text-xs font-medium border border-borderline bg-white rounded-lg">↓ Download skill + license (.zip)</a>
              @endif
              <a href="{{ route('skills.download', $skill->slug) }}" data-catalog-action="catalog_download_requested" data-record-kind="skill" data-record-id="{{ $skill->id }}" data-download-format="markdown" class="px-3 py-2 text-xs font-medium border border-borderline bg-white rounded-lg">↓ Download .md only</a>
              <button type="button" id="copyInstructions" command="--copy" commandfor="skillPromptText" class="px-4 py-2 text-xs font-semibold bg-ink text-paper hover:bg-emeraldTrust rounded-lg">
                Copy Instructions
              </button>
              <span id="copyStatus" role="status" class="text-xs text-muted"></span>
            </div>
            @if (filled($formattedSource))
              <div class="skill-markdown bg-white border border-borderline rounded-2xl p-5 sm:p-7 text-sm leading-relaxed [overflow-wrap:anywhere]">
                {!! $formattedSource !!}
              </div>
              <details class="rounded-xl border border-borderline bg-white">
                <summary class="cursor-pointer px-4 py-3 text-sm font-medium">View original Markdown</summary>
                <pre class="bg-[#181817] text-[#EAE7DF] rounded-b-xl p-5 font-mono text-xs leading-relaxed whitespace-pre-wrap break-words"><code id="skillPromptText">{{ $instructions }}</code></pre>
              </details>
            @else
            <pre class="bg-[#181817] text-[#EAE7DF] rounded-2xl p-5 sm:p-6 font-mono text-xs sm:text-[13px] leading-relaxed whitespace-pre-wrap break-words"><code id="skillPromptText">{{ $instructions }}</code></pre>
            @endif
          @endif
        </section>
        @include('catalog.outcome-form', ['record' => $skill])
        <section id="reviews" class="space-y-6 pt-2">
          <div class="flex flex-wrap items-end justify-between gap-2 border-b border-borderline pb-3">
            <div>
              <h2 class="font-serif text-2xl font-medium text-ink">Community Reviews & Field Notes</h2>
              <p class="text-xs text-muted">Tried this skill on your own project? Share the model you used and the results you got.</p>
            </div>
            @if ($skill->approved_reviews_count)
            <form method="GET" action="{{ route('detail', $skill->slug) }}#reviews" aria-label="Filter reviews" class="flex gap-2">
              <select name="verdict" aria-label="Filter reviews by verdict" class="px-3 py-1.5 border border-borderline rounded-lg text-xs">
                <option value="">All Reviews</option>
                @foreach (\App\Models\Review::VERDICTS as $option)
                  <option @selected($verdict === $option)>{{ $option }}</option>
                @endforeach
              </select>
              <button class="px-3 py-1.5 border border-borderline rounded-lg text-xs">Filter</button>
            </form>
            @endif
          </div>
          <div id="write-review" class="bg-white border border-emeraldTrust/30 rounded-2xl p-5 scroll-mt-20">
            <h3 id="catalog-review-heading" class="font-serif text-xl mb-3">Add Your Review</h3>
            @include('catalog.form-feedback')
            @include('catalog.review-form', ['reviewTarget' => $skill])
          </div>
          @forelse ($reviews as $review)
            <article class="bg-white border border-borderline rounded-2xl p-5">
              <div class="flex flex-wrap justify-between gap-2 text-xs">
                <strong>{{ $review->author }} · {{ $review->created_at->diffForHumans() }}</strong>
                <span class="text-emeraldTrust">{{ $review->model }} · {{ $review->verdict }}</span>
              </div>
              <p class="text-sm my-3">{{ $review->body }}</p>
              <form method="POST" action="{{ route('reviews.vote', $review->id) }}">
                @csrf
                <button class="text-xs text-muted hover:text-emeraldTrust">▲ Helpful review ({{ $review->votes_count }})</button>
              </form>
            </article>
          @empty
            @if ($skill->approved_reviews_count)
              <p class="text-sm text-muted">No reviews match this filter.</p>
            @endif
          @endforelse
          {{ $reviews->links() }}
        </section>
      </div>
      <aside class="lg:col-span-4 space-y-6">
        @if ($skill->compatibility)
          <div class="bg-white border border-borderline rounded-2xl p-5">
            <h3 class="font-serif text-lg mb-3">Model Compatibility</h3>
            <div class="space-y-3 text-xs">
              @foreach ($skill->compatibility as $entry)
                <div class="flex items-center justify-between gap-2">
                  <span>{{ $entry['model'] }}</span>
                  <span class="font-mono text-emeraldTrust">{{ $entry['success'] }}% success</span>
                </div>
                <progress class="w-full h-1.5 accent-[#0F5C4C]" value="{{ $entry['success'] }}" max="100" aria-label="{{ $entry['model'] }} success rate"></progress>
              @endforeach
            </div>
          </div>
        @endif
        @if ($related->isNotEmpty())
          <div class="bg-white border border-borderline rounded-2xl p-5">
            <h3 class="font-serif text-base font-semibold mb-3">Related Skills</h3>
            @foreach ($related as $item)
              <a href="{{ route('detail', $item->slug) }}" class="block py-2 text-xs hover:text-emeraldTrust">{{ $item->title }} @if ($item->approved_reviews_count) · {{ $item->approved_reviews_count }} reviews @endif</a>
            @endforeach
          </div>
        @endif
      </aside>
    </div>
  </div>
@endsection

@push('scripts')
  <script type="module">
    import { trackCatalogAction } from {{ Js::from(asset('js/catalog-usage.js')) }};
    (() => {
      const button = document.getElementById('copyInstructions');
      if (!button) return;

      const status = document.getElementById('copyStatus');
      let timeout;
      let lastMessage = '';

      async function copyInstructions(target) {
        let message;
        try {
          await navigator.clipboard.writeText(target.textContent);
          trackCatalogAction('catalog_copy_success', { record_kind: 'skill', record_id: @json($skill->id) });
          message = 'Copied';
        } catch {
          message = 'Copy failed. Use Download .md to save the instructions.';
        }
        if (message === lastMessage) message += '\u00a0';
        lastMessage = message;
        status.textContent = message;
        clearTimeout(timeout);
        timeout = setTimeout(() => { status.textContent = ''; }, 2500);
      }

      if ('CommandEvent' in window && 'commandForElement' in button) {
        document.getElementById(button.getAttribute('commandfor')).addEventListener('command', (event) => {
          if (event.command === '--copy' && event.source === button) copyInstructions(event.currentTarget);
        });
      } else {
        button.addEventListener('click', () => copyInstructions(document.getElementById(button.getAttribute('commandfor'))));
      }
    })();
  </script>
@endpush
