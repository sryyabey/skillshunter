<section id="observed-trials" class="rounded-2xl border border-borderline bg-white p-6 space-y-4">
  <h2 class="font-serif text-2xl">Observed trials</h2>
  <p class="text-sm text-muted">These are recorded trials, separate from catalog approval and examples supplied by the source.</p>
  @forelse ($trials as $trial)
    <article class="border-t border-borderline pt-4 space-y-2">
      <a href="{{ route('today.show', $trial) }}" class="font-semibold text-emeraldTrust underline">{{ $trial->title }}</a>
      <p class="text-xs text-muted">{{ $trial->model }} · {{ $trial->review_date->format('M j, Y') }}</p>
      @if (! $trial->matchesSource($record))
        <p class="text-sm text-amber-900">Earlier version tested. The current source differs from this trial.</p>
      @else
        <p class="text-xs text-emeraldTrust">Matches the current catalog version.</p>
      @endif
      <p class="text-sm text-muted">{{ $trial->summary }}</p>
      <details><summary class="cursor-pointer text-sm font-medium">Input, observed output and method</summary>
        <h3 class="font-semibold text-sm mt-4">Input</h3><pre class="whitespace-pre-wrap break-words text-sm mt-2">{{ $trial->test_input }}</pre>
        <h3 class="font-semibold text-sm mt-4">Observed output</h3><pre class="whitespace-pre-wrap break-words text-sm mt-2">{{ $trial->test_output }}</pre>
        <h3 class="font-semibold text-sm mt-4">Method</h3><p class="whitespace-pre-wrap break-words text-sm mt-2">{{ $trial->test_method }}</p>
      </details>
    </article>
  @empty
    <p class="text-sm text-muted">No published trial is available for this entry yet. Catalog approval does not mean it has been execution-tested.</p>
  @endforelse
</section>
