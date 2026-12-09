@php
  $reportStatus = match ($riskReport?->status) {
    'flagged_for_review' => 'Findings to review',
    'scan_incomplete' => 'Scan incomplete',
    'no_findings_after_rescan' => 'No findings after rescan',
    'needs_attention' => 'Review could not be completed',
    'pending', 'retry' => 'Rescan pending — initial scan only',
    'removed' => 'Source listing unavailable during review',
    default => 'No RiskAI report available',
  };
  $reportSource = $riskReport?->source_url;
  $reportSource = $reportSource && \Illuminate\Support\Str::isUrl($reportSource, ['https']) ? $reportSource : null;
  $findingLabels = [
    'remote-shell-pipeline' => 'Remote script passed to a shell',
    'remote-shell-substitution' => 'Remote script executed through shell substitution',
    'external-data-transfer' => 'External network operation detected',
    'credentials-with-external-transfer' => 'Credential-related text and an external operation in the same file',
    'credential-handling' => 'Credential handling instructions',
    'credentials-in-url' => 'Credentials in a URL',
    'credentials-in-url-query' => 'Credential-related URL query',
    'fixed-ip-endpoint' => 'Fixed IP endpoint',
    'unencrypted-endpoint' => 'Unencrypted connection',
  ];
@endphp
<section id="riskai-report" aria-labelledby="riskai-heading" class="scroll-mt-24 space-y-3">
  <h2 id="riskai-heading" class="font-serif text-2xl font-medium text-ink">RiskAI report</h2>
  <p class="text-sm text-muted">{{ $reportStatus }}@if ($riskReport) · {{ $riskReport->findings_count }} {{ Str::plural('finding', $riskReport->findings_count) }}@endif</p>
  <details class="rounded-2xl border border-borderline bg-white">
    <summary class="cursor-pointer rounded-2xl px-5 py-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-emeraldTrust">View scan details and limitations</summary>
    <div class="space-y-5 border-t border-borderline p-5 text-sm [overflow-wrap:anywhere]">
      <p>Automated findings are signals for your review, not a verdict that a skill is malicious. Public source code and catalog approval do not guarantee safety. Review the source and permissions before deciding whether to run it.</p>
      @if ($riskReport)
        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div><dt class="font-semibold">Review priority</dt><dd>{{ match ($riskReport->risk_level) { 'high' => 'High-priority review finding', 'review_required' => 'Review suggested', 'no_findings' => 'No findings within scan limits', default => 'Not recorded' } }}</dd></div>
          <div><dt class="font-semibold">Scan coverage</dt><dd>{{ $riskReport->coverage_complete ? 'Complete within scan limits' : 'Incomplete or not established' }}</dd></div>
          <div><dt class="font-semibold">Assessed at</dt><dd>{{ $riskReport->assessed_at ? $riskReport->assessed_at->copy()->utc()->format('M j, Y H:i').' UTC' : 'Not recorded' }}</dd></div>
          <div><dt class="font-semibold">AI assessment</dt><dd>{{ match (data_get($riskReport->model_review, 'status')) {
            'unavailable' => 'Unavailable — no AI assessment was completed',
            'reviewed' => match (data_get($riskReport->model_review, 'assessment')) {
              'risk_remains' => 'Model suggests further risk review',
              'insufficient_evidence' => 'Model found insufficient evidence',
              'no_additional_risk' => 'Model found no additional risk; scan findings still apply',
              default => 'Assessment unavailable',
            },
            default => 'Not evaluated',
          } }}</dd></div>
        </dl>
        @if ($riskReport->coverage_issues)
          <div><h3 class="font-semibold">Coverage limitations</h3><ul class="list-disc pl-5">@foreach ($riskReport->coverage_issues as $coverageIssue)<li>{{ $coverageIssue === 'missing-referenced-file' ? 'A referenced file could not be found; part of the source was not scanned.' : Str::headline($coverageIssue) }}</li>@endforeach</ul></div>
        @endif
        @if ($riskReport->issue)
          <p>Review issue: {{ Str::headline($riskReport->issue) }}</p>
        @endif
        <p class="text-xs text-muted">Rules can match documentation and installation examples. High priority may apply to all findings in a file containing a high-priority pattern. Credential-related text in the same file does not prove credentials were transmitted. No findings does not guarantee safety.</p>
        @if ($reportSource)
          <a href="{{ $reportSource }}" rel="nofollow" class="inline-block text-emeraldTrust underline underline-offset-4">Inspect the recorded source</a>
        @endif
        @if ($riskReport->source_commit)
          <p class="text-xs text-muted">Scanned commit: <code>{{ $riskReport->source_commit }}</code>. This report describes the recorded source; newer versions may differ.</p>
        @endif
        @if ($riskReport->findings)
          <ul class="space-y-3">
            @foreach ($riskReport->findings as $finding)
              <li class="rounded-xl border border-borderline p-3 space-y-1">
                <p class="font-semibold">{{ $findingLabels[$finding['code']] ?? Str::headline($finding['code']) }}</p>
                <p class="text-xs font-mono">{{ $finding['path'] }} · Line {{ $finding['line'] }}</p>
                <p class="text-xs text-muted">{{ ($finding['severity'] ?? null) === 'high' ? 'High-priority review finding' : 'Review suggested' }} · {{ $finding['code'] }}</p>
              </li>
            @endforeach
          </ul>
          @if ($riskReport->findings_count > count($riskReport->findings))
            <p>Showing {{ count($riskReport->findings) }} of {{ $riskReport->findings_count }} findings.</p>
          @endif
        @endif
      @else
        <p>This skill has no RiskAI report available. It may not have been selected for additional review. The absence of a report is not a safety assessment.</p>
      @endif
    </div>
  </details>
</section>
