<footer class="border-t border-borderline bg-[#F3F1EC]">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <a href="{{ route('welcome') }}" class="font-serif text-lg font-semibold text-ink hover:text-emeraldTrust">SkillsHunter</a>

    <nav aria-label="Footer" class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted">
      <a href="{{ route('welcome') }}#skill-directory" class="hover:text-emeraldTrust">Skill Directory</a>
      <a href="{{ route('prompts.index') }}" class="hover:text-emeraldTrust">Prompt Library</a>
      <a href="{{ route('tasks.index') }}" class="hover:text-emeraldTrust">Task Guides</a>
      <a href="{{ route('how-we-list-skills') }}" class="hover:text-emeraldTrust">How We List Skills</a>
      <a href="{{ route('welcome') }}#suggest-skill" class="hover:text-emeraldTrust">Suggest a Skill</a>
      <a href="{{ route('skill-removal.create') }}" class="hover:text-emeraldTrust">Request Skill Removal</a>
      <a href="{{ route('privacy') }}" class="hover:text-emeraldTrust">Privacy Notice</a>
      <a href="{{ route('terms') }}" class="hover:text-emeraldTrust">Terms of Use</a>
    </nav>
  </div>
</footer>
