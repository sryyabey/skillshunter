  @php
    $shareLinks = [
      'Reddit' => 'https://www.reddit.com/submit?'.http_build_query(['url' => $shareUrl, 'title' => $shareTitle], '', '&', PHP_QUERY_RFC3986),
      'Facebook' => 'https://www.facebook.com/sharer/sharer.php?'.http_build_query(['u' => $shareUrl], '', '&', PHP_QUERY_RFC3986),
      'X' => 'https://x.com/intent/tweet?'.http_build_query(['url' => $shareUrl, 'text' => $shareTitle], '', '&', PHP_QUERY_RFC3986),
      'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?'.http_build_query(['url' => $shareUrl], '', '&', PHP_QUERY_RFC3986),
    ];
  @endphp
  <details class="mb-8 group">
    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-full border border-emeraldTrust bg-emeraldTrust px-5 text-sm font-semibold text-white transition-colors hover:border-ink hover:bg-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust [&::-webkit-details-marker]:hidden">
      <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/></svg>
      Share <svg aria-hidden="true" class="size-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="mt-3 w-full max-w-full rounded-2xl border border-borderline bg-white p-4 shadow-sm sm:w-fit">
      <p class="mb-3 text-xs font-semibold text-muted">Share this page</p>
      <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center" aria-label="Share options">
      <button type="button" data-copy-today="" data-url="{{ $shareUrl }}" aria-label="Copy page link" title="Copy link" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-borderline bg-[#F8F7F3] px-3 text-xs font-semibold text-ink transition-colors hover:border-emeraldTrust hover:bg-emeraldTrust/10 hover:text-emeraldTrust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg><span>Copy link</span></button>
      @foreach ($shareLinks as $platform => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Share on {{ $platform }} (opens in a new tab)" title="Share on {{ $platform }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-borderline bg-[#F8F7F3] px-3 text-xs font-semibold text-ink transition-colors hover:border-emeraldTrust hover:bg-emeraldTrust/10 hover:text-emeraldTrust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust">
          @if ($platform === 'Reddit')
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><ellipse cx="12" cy="14" rx="8" ry="5.5"/><circle cx="8.5" cy="13.5" r=".8" fill="currentColor"/><circle cx="15.5" cy="13.5" r=".8" fill="currentColor"/><path d="M9 16.5c1.7 1 4.3 1 6 0M12 8.5l1-4 3.2.7"/><circle cx="18" cy="5.5" r="1.5"/><path d="M4.5 12a2 2 0 1 1 1-3.5M19.5 12a2 2 0 1 0-1-3.5"/></svg>
          @elseif ($platform === 'Facebook')
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-8h2.8l.4-3h-3.2V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9a22 22 0 0 0-2.4-.1c-2.4 0-4 1.4-4 4.1V10H7.7v3h2.7v8h3.1Z"/></svg>
          @elseif ($platform === 'X')
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.5 22H2.3l7.3-8.4L1.9 2h6.5l4.4 6.8L18.9 2Zm-1.1 18h1.7L7.4 3.9H5.6L17.8 20Z"/></svg>
          @else
            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M5 3a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM3.3 8.5h3.4V21H3.3V8.5Zm5.6 0h3.2v1.7h.1c.5-.9 1.6-2 3.4-2 3.6 0 4.3 2.3 4.3 5.4V21h-3.4v-6.6c0-1.6 0-3.6-2.2-3.6s-2.5 1.7-2.5 3.5V21H8.9V8.5Z"/></svg>
          @endif
          <span>{{ $platform }}</span>
        </a>
      @endforeach
      <button type="button" data-copy-today="Instagram" data-url="{{ $shareUrl }}" aria-label="Copy link for Instagram" title="Copy link for Instagram" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-borderline bg-[#F8F7F3] px-3 text-xs font-semibold text-ink transition-colors hover:border-emeraldTrust hover:bg-emeraldTrust/10 hover:text-emeraldTrust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/></svg><span>Instagram</span></button>
      <button type="button" data-copy-today="YouTube" data-url="{{ $shareUrl }}" aria-label="Copy link for YouTube" title="Copy link for YouTube" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-borderline bg-[#F8F7F3] px-3 text-xs font-semibold text-ink transition-colors hover:border-emeraldTrust hover:bg-emeraldTrust/10 hover:text-emeraldTrust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emeraldTrust"><svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5a2.7 2.7 0 0 0-1.9 1.9A28 28 0 0 0 2 12a28 28 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9A28 28 0 0 0 22 12a28 28 0 0 0-.4-4.8ZM10 15.2V8.8l5.2 3.2-5.2 3.2Z"/></svg><span>YouTube</span></button>
      </div>
      <p class="mt-3 text-xs leading-relaxed text-muted">Instagram and YouTube copy the link for you to paste.</p>
      <p id="share-today-status" role="status" aria-live="polite" class="text-sm text-emeraldTrust empty:hidden"></p>
    </div>
  </details>

@pushOnce('scripts')
  <script src="{{ asset('js/today-share.js') }}" defer></script>
@endPushOnce
