<?php

namespace App\Http\Controllers;

use App\Models\CatalogOutcome;
use App\Models\Category;
use App\Models\Review;
use App\Models\RiskAiResult;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use App\Models\TodayReview;
use App\Support\GitHubSuggestionSource;
use App\Support\SkillLicensePackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SkillCatalogController extends Controller
{
    public function index(Request $request): View|Response
    {
        $request->validate([
            'q' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $search = trim($request->string('q')->limit(100, '')->toString());
        $category = $request->string('category')->toString();

        $catalog = Skill::published()
            ->when($category !== '', fn (Builder $query) => $query->whereRelation('category', 'slug', $category));
        $query = (clone $catalog)
            ->with(['category', 'latestReview'])
            ->withCount(['approvedReviews', 'votes'])
            ->when($search !== '', fn (Builder $query) => $query->catalogSearch($search))
            ->orderByDesc('verified_at')->orderByDesc('id');

        $skills = $search === '' && $category === ''
            ? $this->browseCatalog($query)
            : $query->paginate(12);
        $skills->appends(array_filter(
            ['q' => $search, 'category' => $category],
            fn (string $value): bool => $value !== '',
        ));

        $relatedSkills = $search !== '' && $skills->total() === 0
            ? (clone $catalog)->catalogSearch($search, allowPartial: true)
                ->orderByDesc('verified_at')->orderByDesc('id')->limit(5)->get(['title', 'slug'])
            : collect();

        $suggestedSkills = $skills->total() === 0 && $relatedSkills->isEmpty()
            ? Skill::published()->orderByDesc('verified_at')->orderByDesc('id')->limit(5)->get(['title', 'slug'])
            : collect();

        $categories = Category::withCount(['skills as published_skills_count' => fn (Builder $query) => $query->published()])->orderBy('name')->get();
        $categoryName = $categories->firstWhere('slug', $category)?->name;
        $pageTitle = match (true) {
            $search !== '' => 'Search AI skills: '.$search.' — SkillsHunter',
            $categoryName !== null => $categoryName.' AI Skills — SkillsHunter',
            default => 'skillshunter.net — Curated AI Skills & Community Reviews',
        };
        if ($skills->currentPage() > 1) {
            $pageTitle .= ' — Page '.$skills->currentPage();
        }

        $results = [
            'skills' => $skills,
            'relatedSkills' => $relatedSkills,
            'suggestedSkills' => $suggestedSkills,
            'categories' => $categories,
            'search' => $search,
            'category' => $category,
            'pageTitle' => $pageTitle,
        ];

        if ($request->boolean('_catalog_results')) {
            return response()->view('catalog.results', $results)->header('X-Robots-Tag', 'noindex, follow');
        }

        return view('welcome', $results + [
            'suggestedSearches' => array_filter([
                'code review' => 'Review code',
                'spreadsheet' => 'Build a spreadsheet',
                'presentation' => 'Create a presentation',
                'data analysis' => 'Analyze data',
                'content writing' => 'Write content',
            ], fn (string $term): bool => Skill::published()->catalogSearch($term)->exists(), ARRAY_FILTER_USE_KEY),
            'feed' => Review::approved()->whereHas('skill', fn (Builder $query) => $query->published())
                ->with('skill')->latest()->orderByDesc('id')->limit(5)->get(),
            'catalogStatusMessage' => $this->catalogStatusMessage(),
            'publishedCount' => Skill::published()->count(),
        ]);
    }

    public function compare(Request $request): View
    {
        $data = $request->validate([
            'skills' => ['sometimes', 'array', 'list', 'max:3'],
            'skills.*' => ['required', 'string', 'max:255', 'distinct'],
        ]);
        $slugs = $data['skills'] ?? [];
        $skills = Skill::published()->with('category')->withCount('approvedReviews')
            ->whereIn('slug', $slugs)->get()
            ->sortBy(fn (Skill $skill) => array_search($skill->slug, $slugs, true))->values();
        $fields = [
            'summary' => 'Overview', 'use_cases' => 'Use cases', 'compatibility' => 'Compatibility',
            'setup_tip' => 'Setup', 'limitations' => 'Limitations', 'license' => 'License',
            'sample_input' => 'Example input', 'sample_output' => 'Example output',
        ];
        $rows = collect($fields)->map(function (string $label, string $field) use ($skills): array {
            $values = $skills->map(function (Skill $skill) use ($field): string {
                $value = $skill->{$field};

                return is_array($value) ? implode("\n", $value) : (string) ($value ?? '');
            });

            return ['label' => $label, 'values' => $values, 'different' => $values->unique()->count() > 1];
        });

        return view('catalog.compare', compact('skills', 'rows', 'slugs'));
    }

    private function catalogStatusMessage(): string
    {
        if (Cache::has('skill-worker-status:controller')) {
            return 'Checking a skill’s instructions and examples against its source.';
        }
        if (Cache::has('skill-worker-status:finder')) {
            return 'Discovering and cataloging skills from public repositories.';
        }

        $reviewed = Skill::query()->whereNotNull('ai_reviewed_at')->latest('ai_reviewed_at')->first(['ai_reviewed_at'])?->ai_reviewed_at;

        return $reviewed
            ? 'Latest source review completed '.$reviewed->locale('en')->diffForHumans().'.'
            : 'Browse original skill instructions and follow the links to their sources.';
    }

    private function browseCatalog(Builder $query): LengthAwarePaginator
    {
        $listing = Skill::published()->orderByDesc('verified_at')->orderByDesc('id')->get(['id', 'source_url']);
        $rank = $listing->pluck('id')->flip();
        $ordered = $listing->groupBy(function (Skill $skill): string {
            if (preg_match('~\Ahttps://github\.com/([\w.-]+/[\w.-]+)(?:/|$)~i', $skill->source_url ?? '', $source)) {
                return strtolower($source[1]);
            }

            return 'skill:'.$skill->id;
        })->flatMap(fn ($group) => $group->values()->map(
            fn (Skill $skill, int $position): array => ['id' => $skill->id, 'position' => $position],
        ))->sortBy(fn (array $entry) => [$entry['position'], $rank[$entry['id']]])->pluck('id')->values();

        $page = Paginator::resolveCurrentPage();
        $ids = $ordered->forPage($page, 12)->values();
        $skills = $query->whereKey($ids->all())->get()->sortBy(fn (Skill $skill) => $ids->search($skill->id))->values();

        return new LengthAwarePaginator($skills, $ordered->count(), 12, $page, [
            'path' => Paginator::resolveCurrentPath(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $skill = Skill::published()->where('slug', $slug)->with('category')
            ->withCount(['approvedReviews', 'votes'])->firstOrFail();
        $ratings = DB::table('skill_ratings')->where('skill_id', $skill->id);
        $ratingSummary = (clone $ratings)->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();
        $visitorRating = $ratings->where('voter', hash('sha256', $request->session()->token()))->value('rating');
        $verdict = $request->string('verdict')->toString();
        $source = filled($skill->source_url) ? ($skill->source_markdown ?? '') : '';
        $normalizedSource = str_replace("\r\n", "\n", $source);
        $sampleInput = $this->sourceExcerpt($normalizedSource, $skill->sample_input);
        $sampleOutput = $sampleInput !== null ? $this->sourceExcerpt($normalizedSource, $skill->sample_output) : null;
        $decisionSetup = filled($skill->source_url) ? $this->sourceExcerpt($normalizedSource, $skill->setup_tip) : $skill->setup_tip;
        $decisionLimitations = collect($skill->limitations ?? [])->filter(
            fn (string $limitation): bool => blank($skill->source_url) || $this->sourceExcerpt($normalizedSource, $limitation) !== null,
        )->all();
        $formattedSource = null;
        if (filled($skill->source_url) && mb_strlen($source) >= 3000) {
            $body = preg_replace('/\A(?:\x{FEFF})?---[ \t]*\R.*?\R---[ \t]*(?:\R|\z)/su', '', $source);
            if ($skill->slug === 'github-eosphoros-ai-db-gpt-skills-dashboard-builder-ea505300a247') {
                $body = strtr($body, [
                    '`[修改组件]`' => '`[修改组件]` (Edit component)',
                    '`[指标解释]`' => '`[指标解释]` (Explain metric)',
                    '`[异常分析]`' => '`[异常分析]` (Analyze anomaly)',
                ]);
            }

            $html = Str::markdown($body, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 30,
                'max_delimiters_per_line' => 1000,
            ]);
            // Prevent repository content from loading remote images inside the catalog.
            $html = preg_replace('/<img\b[^>]*>/i', '', $html);
            $formattedSource = preg_replace_callback('/<(\/?h)([1-6])>/i',
                fn (array $heading): string => '<'.$heading[1].min(6, (int) $heading[2] + 2).'>', $html);
        }

        return view('detail', [
            'skill' => $skill,
            'trials' => TodayReview::forRecord($skill)->limit(3)->get(),
            'outcomeSummary' => CatalogOutcome::summaryFor($skill),
            'riskReport' => RiskAiResult::query()
                ->join('risk_ai_runs', 'risk_ai_runs.id', '=', 'risk_ai_results.risk_ai_run_id')
                ->where(fn (Builder $query) => $query
                    ->where('risk_ai_results.skill_id', $skill->id)
                    ->orWhere(fn (Builder $query) => $query
                        ->whereNull('risk_ai_results.skill_id')
                        ->where('risk_ai_results.skill_slug', $skill->slug)))
                ->orderByDesc('risk_ai_runs.started_at')->orderByDesc('risk_ai_runs.id')
                ->select('risk_ai_results.*')->first(),
            'verdict' => $verdict,
            'ratingSummary' => $ratingSummary,
            'visitorRating' => $visitorRating,
            'sampleInput' => $sampleInput,
            'sampleOutput' => $sampleOutput,
            'decisionSetup' => $decisionSetup,
            'decisionLimitations' => $decisionLimitations,
            'formattedSource' => $formattedSource,
            'reviews' => $skill->approvedReviews()->withCount('votes')
                ->when(in_array($verdict, Review::VERDICTS, true), fn (Builder $query) => $query->where('verdict', $verdict))
                ->latest()->orderByDesc('id')->paginate(12)->withQueryString()->fragment('reviews'),
            'related' => Skill::published()->where('category_id', $skill->category_id)
                ->whereKeyNot($skill->id)->catalogSearch($skill->title, allowPartial: true)
                ->withCount('approvedReviews')->latest()->limit(4)->get(),
        ]);
    }

    private function sourceExcerpt(string $source, ?string $excerpt): ?string
    {
        $excerpt = trim(str_replace("\r\n", "\n", $excerpt ?? ''));

        return $excerpt !== '' && str_contains($source, $excerpt) ? $excerpt : null;
    }

    public function download(string $slug): StreamedResponse
    {
        $skill = Skill::published()->where('slug', $slug)->firstOrFail();
        $instructions = $skill->publicInstructions();
        abort_unless(filled($instructions), 404);

        return response()->streamDownload(
            static function () use ($instructions): void {
                echo $instructions;
            },
            filled($skill->source_url) ? 'SKILL.md' : $skill->slug.'.md',
            ['Content-Type' => 'text/markdown; charset=UTF-8', 'X-Robots-Tag' => 'noindex'],
        );
    }

    public function package(string $slug): StreamedResponse
    {
        $skill = Skill::published()->where('slug', $slug)->firstOrFail();
        $licensePath = SkillLicensePackage::licensePath($skill);
        abort_unless($licensePath !== null && class_exists(ZipArchive::class), 404);
        $license = file_get_contents($licensePath);
        abort_if($license === false, 500);

        $path = tempnam(sys_get_temp_dir(), 'skill-license-');
        abort_if($path === false, 500);
        try {
            $archive = new ZipArchive;
            abort_unless($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
            $created = $archive->addFromString('SKILL.md', $skill->source_markdown)
                && $archive->addFromString('LICENSE.txt', $license);
            $closed = $archive->close();
            abort_unless($created && $closed, 500);
            $bytes = file_get_contents($path);
            abort_if($bytes === false, 500);
        } finally {
            @unlink($path);
        }

        return response()->streamDownload(
            static function () use ($bytes): void {
                echo $bytes;
            },
            $skill->slug.'-with-license.zip',
            ['Content-Type' => 'application/zip', 'X-Robots-Tag' => 'noindex'],
        );
    }

    public function review(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'skill' => ['required', 'string', 'max:160', Rule::exists('skills', 'slug')->where('is_published', true)],
            'author' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'verdict' => ['required', Rule::in(Review::VERDICTS)],
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $skill = Skill::published()->where('slug', $data['skill'])->firstOrFail();
        unset($data['skill']);
        $skill->reviews()->create($data);

        return redirect()->to(route('detail', $skill->slug).'#reviews')
            ->with('status', 'Your review was submitted for moderation.');
    }

    public function suggest(Request $request): RedirectResponse
    {
        SkillSuggestion::create($request->validate([
            'author' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:3000'],
            'notification_email' => ['nullable', 'email', 'max:255'],
            'github_url' => ['required', 'string', 'max:2048', 'regex:'.GitHubSuggestionSource::PATTERN],
        ]));

        return redirect()->to(route('welcome').'#suggest-skill')->with('status', 'Your skill suggestion was received.');
    }

    public function voteSkill(Request $request, string $slug): RedirectResponse
    {
        $skill = Skill::published()->where('slug', $slug)->firstOrFail();

        DB::table('skill_votes')->insertOrIgnore([
            'skill_id' => $skill->id,
            'voter' => hash('sha256', $request->session()->token()),
        ]);

        return back();
    }

    public function rateSkill(Request $request, string $slug): RedirectResponse
    {
        $skill = Skill::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);

        DB::table('skill_ratings')->upsert([
            'skill_id' => $skill->id,
            'voter' => hash('sha256', $request->session()->token()),
            'rating' => (int) $data['rating'],
        ], ['skill_id', 'voter'], ['rating']);

        return redirect()->to(route('detail', $skill->slug).'#skill-rating')
            ->with('ratingStatus', 'Your rating was saved.');
    }

    public function voteReview(Request $request, int $id): RedirectResponse
    {
        $review = Review::approved()->whereHas('skill', fn (Builder $query) => $query->published())->findOrFail($id);

        DB::table('review_votes')->insertOrIgnore([
            'review_id' => $review->id,
            'voter' => hash('sha256', $request->session()->token()),
        ]);

        return back();
    }
}
