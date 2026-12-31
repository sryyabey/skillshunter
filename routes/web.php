<?php

use App\Http\Controllers\CatalogOutcomeController;
use App\Http\Controllers\LlmsController;
use App\Http\Controllers\PromptCatalogController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SkillCatalogController;
use App\Http\Controllers\SkillMarkdownController;
use App\Http\Controllers\SkillRemovalRequestController;
use App\Http\Controllers\TaskGuideController;
use App\Http\Controllers\TodayController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SkillCatalogController::class, 'index'])->name('welcome');
Route::get('/tasks', [TaskGuideController::class, 'index'])->name('tasks.index');
Route::get('/tasks/{slug}', [TaskGuideController::class, 'show'])->name('tasks.show');
Route::post('/outcomes/{kind}/{slug}', [CatalogOutcomeController::class, 'store'])
    ->whereIn('kind', ['skill', 'prompt'])->middleware('throttle:10,1')->name('outcomes.store');
Route::get('/prompts', [PromptCatalogController::class, 'index'])->name('prompts.index');
Route::get('/prompts/{slug}', [PromptCatalogController::class, 'show'])->name('prompts.show');
Route::post('/prompts/{slug}/preview', [PromptCatalogController::class, 'preview'])
    ->middleware('throttle:30,1')->name('prompts.preview');
Route::get('/compare', [SkillCatalogController::class, 'compare'])->name('skills.compare');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/llms.txt', LlmsController::class)
    ->middleware('throttle:60,1,public-catalog')->name('llms');
Route::get('/skills/{slug}.md', SkillMarkdownController::class)
    ->middleware('throttle:60,1,public-catalog')->name('skills.markdown');
Route::get('/skills/{slug}', [SkillCatalogController::class, 'show'])->name('detail');

Route::get('/skills/{slug}/download', [SkillCatalogController::class, 'download'])->name('skills.download');
Route::get('/skills/{slug}/package', [SkillCatalogController::class, 'package'])->name('skills.package');

Route::view('/how-we-list-skills', 'about.how-we-list-skills')->name('how-we-list-skills');

Route::get('/skill-removal-request', [SkillRemovalRequestController::class, 'create'])->name('skill-removal.create');
Route::post('/skill-removal-request', [SkillRemovalRequestController::class, 'store'])->middleware('throttle:5,1')->name('skill-removal.store');

Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/reviews', [SkillCatalogController::class, 'review'])->name('reviews.store');
    Route::post('/skill-suggestions', [SkillCatalogController::class, 'suggest'])->name('suggestions.store');
    Route::post('/skills/{slug}/vote', [SkillCatalogController::class, 'voteSkill'])->name('skills.vote');
    Route::post('/skills/{slug}/rating', [SkillCatalogController::class, 'rateSkill'])->name('skills.rating.store');
    Route::post('/reviews/{id}/vote', [SkillCatalogController::class, 'voteReview'])->whereNumber('id')->name('reviews.vote');
});

Route::get('/today', [TodayController::class, 'index'])->name('today.index');
Route::get('/today/{review}', [TodayController::class, 'show'])->whereNumber('review')->name('today.show');
