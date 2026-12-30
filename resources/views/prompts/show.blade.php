@extends('layouts.public')

@include('prompts.seo')

@section('content')
<div data-catalog-detail data-record-kind="prompt" data-record-id="{{ $prompt->id }}" @if (request()->routeIs('prompts.preview')) data-preview="1" @endif class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
  <nav aria-label="Breadcrumb" class="mb-4 text-xs text-muted">
    <ol class="flex flex-wrap items-center gap-2">
      @foreach ($seo['breadcrumbs'] as $breadcrumb)
        <li class="flex items-center gap-2">
          @if (! $loop->first)<span aria-hidden="true">/</span>@endif
          @if ($loop->last)<span aria-current="page">{{ $breadcrumb['name'] }}</span>
          @else<a href="{{ $breadcrumb['url'] }}" class="inline-flex min-h-8 items-center hover:text-emeraldTrust">{{ $breadcrumb['name'] }}</a>@endif
        </li>
      @endforeach
    </ol>
  </nav>
  <a href="{{ route('prompts.index', ['category' => $prompt->category]) }}" class="inline-flex min-h-11 items-center text-sm text-emeraldTrust mb-6">← {{ \App\Models\Prompt::CATEGORIES[$prompt->category] }}</a>
  <header class="max-w-3xl mb-9">
    <p class="font-mono text-xs text-muted uppercase mb-3">{{ $prompt->language }} · PROMPT LIBRARY</p>
    <h1 class="font-serif text-4xl sm:text-5xl tracking-tight break-words mb-4">{{ $prompt->title }}</h1>
    <p class="text-muted leading-relaxed">{{ $prompt->summary }}</p>
    <div class="mt-6">@include('layouts.partials.share', ['shareUrl' => route('prompts.show', $prompt->slug), 'shareTitle' => $prompt->title])</div>
  </header>
  <div class="grid lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 min-w-0 space-y-6">
      @if ($prompt->variables)
        <section aria-labelledby="customize-heading" class="rounded-2xl border border-borderline bg-white p-6">
          <h2 id="customize-heading" class="font-serif text-2xl mb-2">Make it yours</h2>
          <p class="text-sm text-muted mb-5">Fill in the details, then prepare your prompt. This does not run an AI model.</p>
          @if ($errors->any())
            <div role="alert" class="mb-4 text-sm text-red-800"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
          @endif
          <form method="POST" action="{{ route('prompts.preview', $prompt->slug) }}#prompt-text" class="space-y-4">
            @csrf
            @foreach ($prompt->variables as $variable)
              <div>
                <label for="variable-{{ $variable['name'] }}" class="block text-sm font-medium mb-2">{{ $variable['label'] }} {{ ($variable['required'] ?? false) ? '(required)' : '(optional)' }}</label>
                <textarea id="variable-{{ $variable['name'] }}" name="values[{{ $variable['name'] }}]" rows="2" maxlength="5000" @required($variable['required'] ?? false) @if ($errors->has('values.'.$variable['name'])) aria-invalid="true" @endif class="w-full rounded-xl border border-borderline bg-paper px-3 py-2 text-base focus-visible:outline-emeraldTrust">{{ old('values.'.$variable['name'], $values[$variable['name']] ?? $variable['default'] ?? '') }}</textarea>
              </div>
            @endforeach
            <button type="submit" class="min-h-12 rounded-xl bg-emeraldTrust px-5 text-sm font-semibold text-white hover:bg-ink">Prepare prompt</button>
          </form>
        </section>
      @endif
      <section aria-labelledby="prompt-text-heading" class="overflow-hidden rounded-2xl border border-borderline bg-white">
        <div class="p-5 border-b border-borderline flex flex-wrap items-center justify-between gap-3">
          <h2 id="prompt-text-heading" class="font-serif text-2xl">Your prompt</h2>
          <div class="flex flex-wrap items-center gap-3">
            <button id="copy-prompt" type="button" command="--copy" commandfor="prompt-text" class="min-h-11 rounded-lg bg-ink px-4 text-sm font-semibold text-paper hover:bg-emeraldTrust">Copy prompt</button>
            <span id="copy-status" role="status" class="text-xs text-muted"></span>
          </div>
        </div>
        <pre id="prompt-text" data-record-id="{{ $prompt->id }}" class="scroll-mt-32 bg-[#181817] text-[#EAE7DF] p-5 sm:p-7 font-mono text-sm leading-relaxed whitespace-pre-wrap break-words">{{ $renderedPrompt }}</pre>
      </section>
      @if ($prompt->source->license === 'MIT' && filled($prompt->source->license_notes))
        <section aria-labelledby="license-heading" class="rounded-2xl border border-borderline bg-white p-6">
          <h2 id="license-heading" class="font-serif text-xl mb-3">Source license notice</h2>
          <p class="text-xs text-muted mb-3">This notice is included when you copy the prompt.</p>
          <pre id="prompt-license-notice" class="whitespace-pre-wrap break-words text-xs text-muted leading-relaxed">{{ $prompt->source->license_notes }}</pre>
        </section>
      @endif
      @include('catalog.trials', ['record' => $prompt])
      @include('catalog.outcome-form', ['record' => $prompt])
      @foreach (['sample_input' => 'Example input', 'sample_output' => 'Example output'] as $field => $label)
        @if (filled($prompt->{$field}))
          <section class="rounded-2xl border border-borderline bg-white p-6">
            <h2 class="font-serif text-2xl mb-3">{{ $label }}</h2>
            <p class="whitespace-pre-wrap break-words text-sm text-muted leading-relaxed">{{ $prompt->{$field} }}</p>
          </section>
        @endif
      @endforeach
    </div>
    <aside class="rounded-2xl border border-borderline bg-[#F3F1EC] p-6 space-y-5">
      <div><h2 class="font-serif text-xl mb-3">How to use it</h2><ol class="list-decimal pl-5 space-y-2 text-sm text-muted"><li>Read the prompt and adapt any details.</li><li>Copy it into your preferred AI tool.</li><li>Review the result before using it.</li></ol></div>
      @if ($prompt->compatible_tools)
        <div><h3 class="text-sm font-semibold mb-2">Listed tools</h3><p class="text-sm text-muted">{{ implode(', ', $prompt->compatible_tools) }}</p></div>
      @endif
      <div><h3 class="text-sm font-semibold mb-2">Original source</h3><a href="{{ $prompt->source_url }}" data-catalog-action="catalog_source_open" data-record-kind="prompt" data-record-id="{{ $prompt->id }}" rel="nofollow noopener noreferrer" class="inline-flex min-h-11 items-center text-sm text-emeraldTrust underline underline-offset-4 break-words">{{ $prompt->source->name }}</a><p class="text-xs text-muted">License: {{ $prompt->source->license }}</p></div>
      <p class="text-xs text-muted border-t border-borderline pt-4 leading-relaxed">Reviewed and editor approved. Reviews are not a guarantee of accuracy or safety. Examples do not imply execution testing.</p>
    </aside>
  </div>
</div>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/prompt-copy.js') }}"></script>
@endpush
