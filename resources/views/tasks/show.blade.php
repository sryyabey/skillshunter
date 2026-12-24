@extends('layouts.public')
@section('title', $guide->title.' — Task guide · SkillsHunter')
@push('meta')
<meta name="description" content="{{ \Illuminate\Support\Str::limit($guide->summary, 160) }}">
<link rel="canonical" href="{{ route('tasks.show', $guide->slug) }}">
<meta property="og:title" content="{{ $guide->title }}">
<meta property="og:description" content="{{ $guide->summary }}">
<meta property="og:url" content="{{ route('tasks.show', $guide->slug) }}">
@endpush
@section('content')
<article class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-10" data-guide="{{ $guide->slug }}">
  <a href="{{ route('tasks.index') }}" class="text-sm text-emeraldTrust">← Task guides</a>
  <header class="max-w-3xl space-y-4"><p class="text-xs font-mono text-emeraldTrust">TASK GUIDE</p><h1 class="font-serif text-4xl sm:text-5xl">{{ $guide->title }}</h1><p class="text-lg text-muted">{{ $guide->summary }}</p><p class="text-sm"><strong>For:</strong> {{ $guide->audience }}</p></header>
  <section class="rounded-2xl border border-borderline bg-white p-6 space-y-4">
    <h2 class="font-serif text-2xl">Start without installing anything</h2>
    <p class="text-sm text-muted">Use this baseline in your AI chat first. If it meets the checklist below, you may not need a skill. This prepares text; it does not send it to an AI model.</p>
    <label for="task-input" class="block font-medium text-sm">Your input</label>
    <textarea id="task-input" rows="7" maxlength="10000" class="w-full rounded-xl border border-borderline bg-paper p-4 text-base">{{ $guide->sample_input }}</textarea>
    <button type="button" id="task-prepare" class="min-h-12 rounded-xl border border-emeraldTrust px-4 text-sm font-semibold">Prepare prompt</button>
    <h3 class="font-semibold">Your prompt</h3>
    <pre id="task-template" hidden>{{ $guide->baseline_prompt }}</pre>
    <pre id="task-prompt" class="whitespace-pre-wrap break-words rounded-xl bg-paper p-4 text-sm">{{ $guide->baseline_prompt }}

{{ $guide->sample_input }}</pre>
    <button type="button" data-copy-target="task-prompt" data-record-kind="task" data-record-id="{{ $guide->id }}" class="min-h-12 rounded-xl bg-emeraldTrust px-5 text-sm font-semibold text-white">Copy prompt</button>
    <span data-copy-status role="status" class="text-sm text-muted"></span>
    <p class="text-xs text-muted">Your input stays in this browser. Only task IDs and action names are used for usage measurement.</p>
    @if (filled($guide->baseline_trial['output'] ?? null))
      <details class="border-t border-borderline pt-4"><summary class="cursor-pointer font-semibold text-sm">Baseline result with the shared example</summary><p class="text-xs text-muted mt-3">{{ $guide->baseline_trial['model'] }} · {{ $guide->baseline_trial['tested_at'] }}</p><pre class="whitespace-pre-wrap break-words text-sm mt-3">{{ $guide->baseline_trial['output'] }}</pre><p class="text-sm whitespace-pre-wrap mt-3">{{ $guide->baseline_trial['method'] }}</p></details>
    @else
      <p class="text-sm text-muted">No observed baseline result has been published yet. The checklist describes what to check, not a measured result.</p>
    @endif
  </section>
  <section class="space-y-4"><h2 class="font-serif text-2xl">How to judge the result</h2><ul class="list-disc pl-5 space-y-2 text-sm text-muted">@foreach ($guide->checklist as $check)<li>{{ $check }}</li>@endforeach</ul></section>
  <section class="space-y-5">
    <h2 class="font-serif text-3xl">Choose a workflow</h2>
    <p class="text-sm text-muted">These are editorial choices for different needs. Trial records identify the shared example and tested instructions. A version warning appears when either has changed.</p>
    @forelse ($choices as $choice)
      @php($record = $choice['record'])
      <article class="rounded-2xl border border-borderline bg-white p-6 space-y-4">
        <p class="text-xs font-mono uppercase text-emeraldTrust">{{ $choice['kind'] }} · {{ $choice['tool'] }}</p>
        <h3 class="font-serif text-2xl">{{ $record->title }}</h3>
        <p class="text-sm text-muted">{{ $record->summary }}</p>
        <dl class="grid sm:grid-cols-2 gap-5 text-sm">
          <div><dt class="font-semibold mb-1">Why it is here</dt><dd>{{ $choice['reason'] }}</dd></div>
          <div><dt class="font-semibold mb-1">Choose it when</dt><dd>{{ $choice['best_for'] }}</dd></div>
          <div class="sm:col-span-2"><dt class="font-semibold mb-1">Limits and requirements</dt><dd class="whitespace-pre-wrap">{{ $choice['limitations'] }}</dd></div>
        </dl>
        <h4 class="font-semibold text-sm">Get started in {{ $choice['tool'] }}</h4>
        <ol class="list-decimal pl-5 space-y-2 text-sm">@foreach (preg_split('/\R/u', trim($choice['steps']), -1, PREG_SPLIT_NO_EMPTY) as $step)<li>{{ $step }}</li>@endforeach</ol>
        @if ($choice['recorded_trial'])
          @php($recorded = $choice['recorded_trial'])
          <section class="rounded-xl border border-borderline bg-paper p-4 space-y-3">
            <h4 class="font-semibold text-sm">Recorded text-only trial</h4>
            <p class="text-xs text-muted">{{ $recorded['model'] }} · {{ $recorded['tested_at'] }}</p>
            @if (! $choice['recorded_trial_current'])
              <p class="text-sm font-medium text-amber-900">Historical result: the instructions or shared example have changed since this trial.</p>
            @else
              <p class="text-xs text-emeraldTrust">Matches the current instructions and shared example.</p>
            @endif
            <p class="text-sm font-semibold">{{ $recorded['outcome'] === 'needs_input' ? 'Needs more input under the trial conditions' : 'Produced a response under the trial conditions' }}</p>
            <p class="text-sm">{{ $recorded['summary'] }}</p>
            <details><summary class="cursor-pointer text-sm font-medium">Observed response and method</summary>
              <pre class="whitespace-pre-wrap break-words mt-4 text-sm">{{ $recorded['output'] }}</pre>
              <h5 class="font-semibold text-sm mt-4">Method and limitations</h5>
              <p class="whitespace-pre-wrap text-sm mt-2">{{ $recorded['method'] }}</p>
              <p class="text-xs text-muted mt-3 break-all">Tested instructions SHA-256: {{ $recorded['source_sha256'] }}</p>
            </details>
            <p class="text-xs text-muted">This checks instruction behavior in a chat. It does not verify installation or tool integrations.</p>
          </section>
        @elseif ($choice['trial'])
          <div class="rounded-xl bg-paper p-4 space-y-3"><h4 class="font-semibold text-sm">Observed result with the shared example</h4><p class="text-xs text-muted">{{ $choice['trial']->model }} · {{ $choice['trial']->review_date->format('M j, Y') }}</p><p class="text-sm">{{ $choice['trial']->summary }}</p><details><summary class="cursor-pointer text-sm">Observed output</summary><pre class="whitespace-pre-wrap break-words mt-3 text-sm">{{ $choice['trial']->test_output }}</pre></details><a class="text-sm text-emeraldTrust underline" href="{{ route('today.show', $choice['trial']) }}">Read method and full trial</a></div>
        @else
          <p class="text-sm text-muted">No comparable published trial for the current version yet. This is a source-based recommendation, not a tested winner.</p>
        @endif
        <a href="{{ $choice['kind'] === 'skill' ? route('detail', $record->slug) : route('prompts.show', $record->slug) }}" data-catalog-action="recommendation_open" data-record-kind="{{ $choice['kind'] }}" data-record-id="{{ $record->id }}" data-task-id="{{ $guide->id }}" class="inline-flex min-h-12 items-center rounded-xl bg-ink px-5 text-sm font-semibold text-paper">{{ $choice['kind'] === 'skill' ? 'View skill and source' : 'Customize and copy prompt' }}</a>
      </article>
    @empty
      <p class="text-muted">Catalog recommendations are being updated. You can still try the baseline above.</p>
    @endforelse
  </section>
</article>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/task-guide.js') }}"></script>@endpush
