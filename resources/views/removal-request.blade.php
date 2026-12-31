@extends('layouts.public')

@section('title', 'Request Skill Removal | SkillsHunter')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-12">
  <h1 class="font-serif text-4xl mb-4">Request skill removal</h1>
  <p class="text-muted mb-6">If you own or represent the source of a listed skill, use this form to request its removal. We may need to verify your relationship to the source before acting.</p>
  @if (session('status'))
    <p role="status" class="rounded-xl bg-emerald-50 text-emerald-900 p-4 mb-6">{{ session('status') }}</p>
  @endif
  @if ($errors->any())
    <div role="alert" class="rounded-xl bg-red-50 text-red-900 p-4 mb-6"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif
  <form action="{{ route('skill-removal.store') }}" method="POST" class="space-y-5">
    @csrf
    <div><label for="skill_slug" class="block text-sm font-medium mb-1">Skill page URL or slug</label><input id="skill_slug" name="skill_slug" value="{{ old('skill_slug', is_string($skillSlug) ? $skillSlug : '') }}" required maxlength="2048" class="w-full rounded-xl border border-borderline bg-white px-4 py-3"><p class="text-xs text-muted mt-1">Paste the skill page URL or enter the last part after /skills/.</p></div>
    <div><label for="name" class="block text-sm font-medium mb-1">Your name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" class="w-full rounded-xl border border-borderline bg-white px-4 py-3"></div>
    <div><label for="email" class="block text-sm font-medium mb-1">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-borderline bg-white px-4 py-3"></div>
    <div><label for="reason" class="block text-sm font-medium mb-1">Reason and relationship to the source</label><textarea id="reason" name="reason" required maxlength="3000" rows="6" class="w-full rounded-xl border border-borderline bg-white px-4 py-3">{{ old('reason') }}</textarea></div>
    <button class="rounded-xl bg-ink text-paper px-5 py-3 font-medium" type="submit">Submit request</button>
  </form>
</div>
@endsection
