@php($outcomeKind = $record instanceof \App\Models\Skill ? 'skill' : 'prompt')
<section id="usage-feedback" class="rounded-2xl border border-borderline bg-white p-6 space-y-4 scroll-mt-24">
  <h2 class="font-serif text-2xl">Did it work for you?</h2>
  <p class="text-sm text-muted">Choose the tool you tried. No written review needed.</p>
  @if (session('outcomeStatus'))<p role="status" class="text-sm text-emeraldTrust">{{ session('outcomeStatus') }}</p>@endif
  @error('tool')<p role="alert" class="text-sm text-red-800">{{ $message }}</p>@enderror
  @error('outcome')<p role="alert" class="text-sm text-red-800">{{ $message }}</p>@enderror
  <form action="{{ route('outcomes.store', ['kind' => $outcomeKind, 'slug' => $record->slug]) }}" method="POST" class="space-y-4">
    @csrf
    <label class="block text-sm font-medium" for="outcome-tool">Tool used</label>
    <select id="outcome-tool" name="tool" required class="w-full min-h-12 rounded-xl border border-borderline bg-paper px-3">
      <option value="">Choose a tool</option>
      @foreach (\App\Models\CatalogOutcome::TOOLS as $tool)
        <option value="{{ $tool }}" @selected(old('tool', session('catalogOutcome.tool')) === $tool)>{{ $tool }}</option>
      @endforeach
    </select>
    <div class="flex flex-wrap gap-2">
      @foreach (\App\Models\CatalogOutcome::OUTCOMES as $value => $label)
        <button name="outcome" value="{{ $value }}" class="min-h-12 rounded-xl border border-borderline px-4 text-sm font-semibold hover:border-emeraldTrust">{{ $label }}</button>
      @endforeach
    </div>
  </form>
  <p class="text-xs text-muted">Community reports for the current version, across all tools. These are session-based reports, not independently verified tests. You can update your result for a tool.</p>
  <ul class="flex flex-wrap gap-4 text-sm">
    @foreach ($outcomeSummary as $item)<li>{{ $item['label'] }}: <strong>{{ $item['total'] }}</strong></li>@endforeach
  </ul>
</section>
