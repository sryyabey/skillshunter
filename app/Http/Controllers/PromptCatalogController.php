<?php

namespace App\Http\Controllers;

use App\Models\CatalogOutcome;
use App\Models\Prompt;
use App\Models\TodayReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromptCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', Rule::in(array_keys(Prompt::CATEGORIES))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $search = trim($data['q'] ?? '');
        $category = $data['category'] ?? '';
        $query = Prompt::published()->with('source');
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($search !== '') {
            $term = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("summary LIKE ? ESCAPE '!'", [$term]));
        }

        $prompts = $query->latest('id')->paginate(12)->appends(array_filter(
            ['q' => $search, 'category' => $category],
            fn (string $value): bool => $value !== '',
        ));
        $categoryName = Prompt::CATEGORIES[$category] ?? null;
        $name = $search !== '' ? 'Prompt search: '.$search : ($categoryName ? $categoryName.' AI Prompts' : 'AI Prompt Library');
        $page = $prompts->currentPage();
        $description = $categoryName
            ? 'Explore '.$categoryName.' prompts reviewed for quality and risk. Personalize a template and copy it into your AI workflow.'
            : 'Browse reviewed AI prompts for games, Excel, images, writing and productivity. Personalize a template and copy it into your AI workflow.';
        if ($page > 1) {
            $description .= ' Page '.$page.'.';
        }
        $canonical = $this->publicUrl('prompts.index', array_filter(
            ['q' => $search, 'category' => $category, 'page' => $page > 1 ? $page : null],
            fn (mixed $value): bool => $value !== '' && $value !== null,
        ));
        $seo = [
            'title' => $name.($page > 1 ? ' — Page '.$page : '').' — SkillsHunter',
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $search !== '' || ($prompts->isEmpty() && ($category !== '' || $page > 1)) ? 'noindex, follow' : 'index, follow',
            'schema' => [
                '@context' => 'https://schema.org', '@type' => 'CollectionPage',
                'name' => $name, 'description' => $description, 'url' => $canonical, 'inLanguage' => 'en',
                'mainEntity' => [
                    '@type' => 'ItemList', 'numberOfItems' => $prompts->count(),
                    'itemListElement' => $prompts->getCollection()->values()->map(fn (Prompt $prompt, int $index): array => [
                        '@type' => 'ListItem', 'position' => ($prompts->firstItem() ?? 1) + $index,
                        'name' => $prompt->title, 'url' => $this->publicUrl('prompts.show', ['slug' => $prompt->slug]),
                    ])->all(),
                ],
            ],
        ];

        return view('prompts.index', [
            'prompts' => $prompts, 'seo' => $seo,
            'categories' => Prompt::CATEGORIES,
            'categoryCounts' => Prompt::published()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category'),
            'search' => $search, 'category' => $category,
        ]);
    }

    public function show(string $slug): View
    {
        $prompt = Prompt::published()->with('source')->where('slug', $slug)->firstOrFail();

        return view('prompts.show', $this->usageData($prompt) + ['prompt' => $prompt, 'renderedPrompt' => $prompt->template, 'values' => [], 'seo' => $this->detailSeo($prompt)]);
    }

    public function preview(Request $request, string $slug): Response
    {
        $prompt = Prompt::published()->with('source')->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['values' => ['present', 'array', 'max:30'], 'values.*' => ['nullable', 'string', 'max:5000']]);
        $values = $data['values'];
        if (array_diff(array_keys($values), array_column($prompt->variables ?? [], 'name'))) {
            throw ValidationException::withMessages(['values' => 'Unknown template variable.']);
        }
        $replacements = [];
        foreach ($prompt->variables ?? [] as $variable) {
            $value = array_key_exists($variable['name'], $values) ? ($values[$variable['name']] ?? '') : ($variable['default'] ?? '');
            if (($variable['required'] ?? false) && trim($value) === '') {
                throw ValidationException::withMessages(['values.'.$variable['name'] => 'This variable is required.']);
            }
            $replacements['{{'.$variable['name'].'}}'] = $value;
        }

        return response()->view('prompts.show', $this->usageData($prompt) + [
            'prompt' => $prompt, 'renderedPrompt' => strtr($prompt->template, $replacements),
            'values' => $values, 'seo' => $this->detailSeo($prompt, preview: true),
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'private, no-store');
    }

    private function publicUrl(string $route, array $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, absolute: false);
    }

    private function usageData(Prompt $prompt): array
    {
        return [
            'trials' => TodayReview::forRecord($prompt)->limit(3)->get(),
            'outcomeSummary' => CatalogOutcome::summaryFor($prompt),
        ];
    }

    private function detailSeo(Prompt $prompt, bool $preview = false): array
    {
        $canonical = $this->publicUrl('prompts.show', ['slug' => $prompt->slug]);
        $description = Str::limit(Str::squish(strip_tags($prompt->summary)), 160);
        $breadcrumbs = [
            ['name' => 'Home', 'url' => $this->publicUrl('welcome')],
            ['name' => 'Prompt Library', 'url' => $this->publicUrl('prompts.index')],
            ['name' => Prompt::CATEGORIES[$prompt->category], 'url' => $this->publicUrl('prompts.index', ['category' => $prompt->category])],
            ['name' => $prompt->title, 'url' => $canonical],
        ];

        return [
            'title' => $prompt->title.' — AI Prompt · SkillsHunter',
            'description' => $description, 'canonical' => $canonical,
            'robots' => $preview ? 'noindex, nofollow' : 'index, follow',
            'breadcrumbs' => $breadcrumbs,
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebPage', '@id' => $canonical.'#webpage', 'url' => $canonical,
                        'name' => $prompt->title, 'description' => $description, 'inLanguage' => 'en',
                        'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                        'mainEntity' => ['@id' => $canonical.'#prompt'],
                    ],
                    [
                        '@type' => 'CreativeWork', '@id' => $canonical.'#prompt', 'url' => $canonical,
                        'name' => $prompt->title, 'description' => $description, 'inLanguage' => $prompt->language,
                        'genre' => Prompt::CATEGORIES[$prompt->category], 'isBasedOn' => $prompt->source_url,
                        'datePublished' => $prompt->approved_at->toAtomString(),
                        'dateModified' => $prompt->updated_at->toAtomString(),
                    ],
                    [
                        '@type' => 'BreadcrumbList', '@id' => $canonical.'#breadcrumb',
                        'itemListElement' => array_map(fn (array $item, int $index): array => [
                            '@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url'],
                        ], $breadcrumbs, array_keys($breadcrumbs)),
                    ],
                ],
            ],
        ];
    }
}
