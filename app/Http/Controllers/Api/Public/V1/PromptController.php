<?php

namespace App\Http\Controllers\Api\Public\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Public\V1\PromptResource;
use App\Models\Prompt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PromptController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'q' => ['sometimes', 'string', 'max:200'], 'category' => ['sometimes', Rule::in(array_keys(Prompt::CATEGORIES))],
            'language' => ['sometimes', 'string', 'max:10'], 'tool' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $query = Prompt::published()->with('source');
        foreach (['category', 'language'] as $field) {
            if (isset($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }
        if (isset($data['tool'])) {
            $query->whereJsonContains('compatible_tools', $data['tool']);
        }
        if (filled($data['q'] ?? null)) {
            $term = '%'.strtr(trim($data['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("summary LIKE ? ESCAPE '!'", [$term]));
        }

        return PromptResource::collection($query->latest('id')->paginate($data['per_page'] ?? 20)->withQueryString());
    }

    public function show(string $slug): PromptResource
    {
        return new PromptResource($this->findPublished($slug));
    }

    public function render(Request $request, string $slug): JsonResponse
    {
        $prompt = $this->findPublished($slug);
        $data = $request->validate(['values' => ['present', 'array', 'max:30'], 'values.*' => ['nullable', 'string', 'max:5000']]);
        $values = $data['values'];
        $variables = $prompt->variables ?? [];
        if (array_diff(array_keys($values), array_column($variables, 'name'))) {
            throw ValidationException::withMessages(['values' => 'Unknown template variable.']);
        }
        $replacements = [];
        foreach ($variables as $variable) {
            $value = array_key_exists($variable['name'], $values) ? ($values[$variable['name']] ?? '') : ($variable['default'] ?? '');
            if (($variable['required'] ?? false) && trim($value) === '') {
                throw ValidationException::withMessages(['values.'.$variable['name'] => 'This variable is required.']);
            }
            $replacements['{{'.$variable['name'].'}}'] = $value;
        }

        return response()->json(['data' => ['slug' => $prompt->slug, 'revision' => $prompt->revision, 'prompt' => strtr($prompt->template, $replacements)]]);
    }

    private function findPublished(string $slug): Prompt
    {
        return Prompt::published()->with('source')->where('slug', $slug)->firstOrFail();
    }
}
