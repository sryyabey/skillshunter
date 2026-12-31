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

