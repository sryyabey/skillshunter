@extends('layouts.public')

@section('title', 'How We List Skills — SkillsHunter')

@push('meta')
  <meta name="description" content="Learn how SkillsHunter discovers skill sources, checks for duplicates, reviews original instructions, and requires editorial approval before publication.">
  <link rel="canonical" href="{{ route('how-we-list-skills') }}">
@endpush

@section('navigation')
  <a href="{{ route('welcome') }}#skill-directory" class="hover:text-emeraldTrust">Skill Directory</a>
  <a href="{{ route('how-we-list-skills') }}" aria-current="page" class="text-emeraldTrust">How We List Skills</a>
@endsection

@section('content')
  <article class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-14 text-muted leading-relaxed">
    <header class="border-b border-borderline pb-8 mb-8 space-y-4">
      <a href="{{ route('welcome') }}" class="inline-flex min-h-11 items-center text-sm text-emeraldTrust underline underline-offset-4">Back to the skill directory</a>
      <p class="text-xs font-semibold uppercase tracking-widest text-emeraldTrust">Our listing process</p>
      <h1 class="font-serif text-4xl sm:text-5xl text-ink">How We List Skills</h1>
      <p class="text-lg">Every listing starts with a source. We discover skills, compare them with our existing catalog, and review their original instructions before an editor decides whether to publish them.</p>
      <p>Our goal is a catalog where you can understand what a skill does and trace it back to the material it is based on.</p>
    </header>

    <div class="space-y-9">
      <section aria-labelledby="discover-heading" class="space-y-3">
        <h2 id="discover-heading" class="font-serif text-2xl text-ink">1. Discover new sources</h2>
        <p>FinderAI searches public repositories on platforms such as GitHub and GitLab for skill files. Configured Bitbucket workspaces can also be included. Discovery covers new repositories as well as new files in sources we already know.</p>
        <p>When we find a source, we record its original URL, file contents, and commit revision. This preserves the version used for our review, even if the upstream repository changes later.</p>
      </section>

      <section aria-labelledby="compare-heading" class="space-y-3">
        <h2 id="compare-heading" class="font-serif text-2xl text-ink">2. Compare with existing records</h2>
        <p>A discovered file does not automatically become a new listing. We compare its source identity and content with records already in our catalog.</p>
        <ul class="list-disc pl-5 space-y-2">
          <li>Known source files are recognized by their platform, repository, and file path.</li>
          <li>Matching content is treated as a duplicate, including copies found in different repositories or on different platforms.</li>
          <li>Changes to a known source are saved in an update queue for an editor to compare and accept, rather than automatically replacing the existing catalog entry.</li>
        </ul>
        <p>These checks help reduce duplicate listings. Similar names alone do not establish that two skills are the same.</p>
      </section>

      <section aria-labelledby="draft-heading" class="space-y-3">
        <h2 id="draft-heading" class="font-serif text-2xl text-ink">3. Create an unpublished draft</h2>
        <p>A new, distinct source is saved as a draft with its original link and instructions. It is not visible as a published catalog listing at this stage.</p>
        <p>Discovery means we have found a candidate. It does not mean the skill has been reviewed or approved.</p>
      </section>

      <section aria-labelledby="review-heading" class="space-y-3">
        <h2 id="review-heading" class="font-serif text-2xl text-ink">4. Review the instructions and related files</h2>
        <p>ControllerAI evaluates drafts against our catalog standards. It checks whether the source contains usable instructions, whether the description is supported by those instructions, and whether relevant files contain issues that need attention.</p>
        <p>The review includes:</p>
        <ul class="list-disc pl-5 space-y-2">
          <li>Identifying incomplete, placeholder, or unverifiable content.</li>
          <li>Statically inspecting accessible instructions, related text files, and scripts.</li>
          <li>Flagging patterns involving credentials, external data transfers, and suspicious instructions.</li>
          <li>Preparing titles, summaries, categories, and documented examples based on the source.</li>
        </ul>
        <p>We do not execute repository code or commands during this review. Automated checks can miss issues or flag legitimate behavior, so they are not a safety certification.</p>
        <p>Static findings and incomplete scans are advisory notes for editors. Requirements such as API access, external services, or scripts do not by themselves disqualify a skill. Sources without usable instructions can be rejected; new listings are not automatically published.</p>
      </section>

      <section aria-labelledby="approval-heading" class="space-y-3">
        <h2 id="approval-heading" class="font-serif text-2xl text-ink">5. Require editorial approval before publication</h2>
        <p>New listings remain drafts until an editor approves publication. For an existing published listing, AI suggestions are kept separately until an editor accepts them; the current listing stays available.</p>
        <p>Catalog descriptions are grounded in the available source material. We retain the original source link so you can inspect the instructions and requirements yourself.</p>
      </section>

      <section aria-labelledby="meaning-heading" class="rounded-2xl border border-borderline bg-[#F3F1EC] p-5 sm:p-6 space-y-3">
        <h2 id="meaning-heading" class="font-serif text-2xl text-ink">What a listing means</h2>
        <p>A published listing means the skill has gone through our catalog process and received editorial approval. It does not guarantee compatibility with every environment or that the skill is free of security risks.</p>
        <p>Before using a skill, review its current source, license, required permissions, and any commands it asks you to run. Our review applies to the recorded revision; later upstream changes may not have been reviewed.</p>
      </section>
    </div>

    <div class="mt-10 border-t border-borderline pt-6">
      <a href="{{ route('welcome') }}#skill-directory" class="inline-flex min-h-11 items-center font-medium text-emeraldTrust underline underline-offset-4">Explore the skill directory</a>
    </div>
  </article>
@endsection
