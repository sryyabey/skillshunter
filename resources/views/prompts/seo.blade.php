@section('title', $seo['title'])
@push('meta')
  <meta name="description" content="{{ $seo['description'] }}">
  <meta name="robots" content="{{ $seo['robots'] }}">
  <link rel="canonical" href="{{ $seo['canonical'] }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="SkillsHunter">
  <meta property="og:locale" content="en_US">
  <meta property="og:title" content="{{ $seo['title'] }}">
  <meta property="og:description" content="{{ $seo['description'] }}">
  <meta property="og:url" content="{{ $seo['canonical'] }}">
  @isset($prompt)
    <meta property="og:image" content="{{ asset('images/prompts-share.png') }}">
    <meta property="og:image:alt" content="SkillsHunter Prompts: find your next prompt">
    <meta name="twitter:image" content="{{ asset('images/prompts-share.png') }}">
  @endisset
  <meta name="twitter:card" content="{{ isset($prompt) ? 'summary_large_image' : 'summary' }}">
  <meta name="twitter:title" content="{{ $seo['title'] }}">
  <meta name="twitter:description" content="{{ $seo['description'] }}">
  <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
@endpush
