<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TaskGuide;
use App\Models\TodayReview;
use Illuminate\Http\Response;
use XMLWriter;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $origin = rtrim(config('app.url'), '/');
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $xml->startElement('url');
        $xml->writeElement('loc', $origin.route('welcome', absolute: false));
        $xml->endElement();

        $xml->startElement('url');
        $xml->writeElement('loc', $origin.route('how-we-list-skills', absolute: false));
        $xml->endElement();

        $xml->startElement('url');
        $xml->writeElement('loc', $origin.route('prompts.index', absolute: false));
        $xml->endElement();

        $xml->startElement('url');
        $xml->writeElement('loc', $origin.route('today.index', absolute: false));
        $xml->endElement();

        foreach (Category::whereHas('skills', fn ($query) => $query->published())->orderBy('id')->get(['slug']) as $category) {
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('welcome', ['category' => $category->slug], absolute: false));
            $xml->endElement();
        }

        foreach (TodayReview::visible()->select('id')->lazyById() as $review) {
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('today.show', $review, absolute: false));
            $xml->endElement();
        }

        foreach (TaskGuide::published()->select(['id', 'slug', 'updated_at'])->lazyById() as $guide) {
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('tasks.show', $guide->slug, absolute: false));
            $xml->writeElement('lastmod', $guide->updated_at->toAtomString());
            $xml->endElement();
        }

        foreach (Prompt::published()->select('category')->distinct()->pluck('category') as $category) {
            if (! array_key_exists($category, Prompt::CATEGORIES)) {
                continue;
            }
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('prompts.index', ['category' => $category], absolute: false));
            $xml->endElement();
        }

        foreach (Prompt::published()->select(['id', 'slug', 'updated_at'])->lazyById() as $prompt) {
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('prompts.show', $prompt->slug, absolute: false));
            $xml->writeElement('lastmod', $prompt->updated_at->toAtomString());
            $xml->endElement();
        }

        foreach (Skill::published()->select(['id', 'slug', 'updated_at'])->lazyById() as $skill) {
            $xml->startElement('url');
            $xml->writeElement('loc', $origin.route('detail', $skill->slug, absolute: false));
            if ($skill->updated_at) {
                $xml->writeElement('lastmod', $skill->updated_at->toAtomString());
            }
            $xml->endElement();
        }

        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
