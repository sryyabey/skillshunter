<?php

use App\Http\Controllers\Api\Public\V1\PromptController;
use App\Http\Controllers\Api\Public\V1\SkillController as PublicSkillController;
use App\Http\Controllers\Api\V1\CommunityOpportunityController;
use App\Http\Controllers\Api\V1\CommunitySourceController;
use App\Http\Controllers\Api\V1\DiscoveryJobController;
use App\Http\Controllers\Api\V1\OrchestratorController;
use App\Http\Controllers\Api\V1\PromptWorkflowController;
use App\Http\Controllers\Api\V1\RiskAiSyncController;
use App\Http\Controllers\Api\V1\SkillController;
use App\Http\Controllers\Api\V1\SkillDiscoverySourceController;
use App\Http\Controllers\Api\V1\SkillQualityReviewController;
use App\Http\Controllers\Api\V1\SkillWorkerStatusController;
use App\Http\Controllers\Api\V1\SuggestionReviewController;
use App\Http\Controllers\Api\V1\TodayReviewController;
use App\Http\Middleware\AuthenticateSkillIntegration;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/riskai')->name('api.v1.riskai.')
    ->middleware(['throttle:60,1,riskai-sync', AuthenticateSkillIntegration::class.':quality_token'])
    ->group(function (): void {
        Route::get('/capabilities', [RiskAiSyncController::class, 'capabilities'])->name('capabilities');
        Route::post('/sync', [RiskAiSyncController::class, 'store'])->name('sync');
    });

Route::prefix('v1/community')->name('api.v1.community.')
    ->middleware(['throttle:60,1,community-ai', AuthenticateSkillIntegration::class.':community_token'])
    ->group(function (): void {
        Route::get('/capabilities', [CommunitySourceController::class, 'capabilities'])->name('capabilities');
        Route::get('/sources', [CommunitySourceController::class, 'index'])->name('sources.index');
        Route::get('/skills', [CommunityOpportunityController::class, 'skills'])->name('skills.index');
        Route::get('/opportunities', [CommunityOpportunityController::class, 'index'])->name('opportunities.index');
        Route::post('/opportunities', [CommunityOpportunityController::class, 'store'])->name('opportunities.store');
        Route::post('/opportunities/claim', [CommunityOpportunityController::class, 'claim'])->name('opportunities.claim');
        Route::get('/opportunities/{opportunity}', [CommunityOpportunityController::class, 'show'])->whereNumber('opportunity')->name('opportunities.show');
        Route::patch('/opportunities/{opportunity}', [CommunityOpportunityController::class, 'complete'])->whereNumber('opportunity')->name('opportunities.complete');
    });

Route::prefix('public/v1')->name('api.public.v1.')
    ->middleware('throttle:60,1,public-catalog')
    ->group(function (): void {
        Route::get('/skills', [PublicSkillController::class, 'index'])->name('skills.index');
        Route::get('/skills/{slug}', [PublicSkillController::class, 'show'])->name('skills.show');
        Route::get('/categories', [PublicSkillController::class, 'categories'])->name('categories.index');
    });

Route::prefix('v1')->name('api.v1.')
    ->middleware(['throttle:60,1,skill-integration', AuthenticateSkillIntegration::class])
    ->group(function (): void {
        Route::get('/discovery-sources', [SkillDiscoverySourceController::class, 'index']);
        Route::post('/discovery-sources', [SkillDiscoverySourceController::class, 'store']);
        Route::post('/suggestion-reviews/claim', [SuggestionReviewController::class, 'claim']);
        Route::patch('/suggestion-reviews/{id}', [SuggestionReviewController::class, 'complete'])->whereNumber('id');
        Route::post('/worker-status/finder', [SkillWorkerStatusController::class, 'finder']);
        Route::post('/discovery-jobs/claim', [DiscoveryJobController::class, 'claim']);
        Route::patch('/discovery-jobs/{id}', [DiscoveryJobController::class, 'update'])->whereNumber('id');
        Route::get('/skill-categories', [SkillController::class, 'categories'])->name('skill-categories.index');
        Route::get('/skills', [SkillController::class, 'index'])->name('skills.index');
        Route::get('/skills/{slug}', [SkillController::class, 'show'])->name('skills.show');
        Route::put('/skills/{slug}', [SkillController::class, 'upsert'])->name('skills.upsert');
    });

Route::prefix('v1/skill-quality-reviews')->name('api.v1.skill-quality-reviews.')
    ->middleware(['throttle:60,1,skill-quality-review', AuthenticateSkillIntegration::class.':quality_token'])
    ->group(function (): void {
        Route::get('/capabilities', [SkillQualityReviewController::class, 'capabilities'])->name('capabilities');
        Route::post('/claim', [SkillQualityReviewController::class, 'claim'])->name('claim');
        Route::post('/{skill}/reject', [SkillQualityReviewController::class, 'reject'])->whereNumber('skill')->name('reject');
        Route::patch('/{skill}', [SkillQualityReviewController::class, 'complete'])->whereNumber('skill')->name('complete');
    });

Route::post('/v1/worker-status/controller', [SkillWorkerStatusController::class, 'controller'])
    ->middleware(['throttle:60,1,skill-quality-review', AuthenticateSkillIntegration::class.':quality_token']);

// Separate credentials prevent discovery workers from submitting quality or risk verdicts.
foreach (['discovery' => 'prompt_finder_token', 'quality' => 'prompt_quality_token', 'risk' => 'prompt_risk_token'] as $stage => $tokenKey) {
    Route::prefix('v1/prompts/'.$stage)->name('api.v1.prompts.'.$stage.'.')
        ->middleware(['throttle:60,1,prompt-workers', AuthenticateSkillIntegration::class.':'.$tokenKey])
        ->group(function () use ($stage): void {
            Route::get('/capabilities', [PromptWorkflowController::class, 'capabilities'])->defaults('stage', $stage)->name('capabilities');
            Route::post('/claim', [PromptWorkflowController::class, 'claim'])->defaults('stage', $stage)->name('claim');
            Route::patch('/jobs/{job}', [PromptWorkflowController::class, 'complete'])->whereNumber('job')->defaults('stage', $stage)->name('complete');
            Route::get('/runs/{run}', [PromptWorkflowController::class, 'run'])->whereUuid('run')->defaults('stage', $stage)->name('run');
        });
}

Route::prefix('public/v1/prompts')->name('api.public.v1.prompts.')->middleware('throttle:60,1,public-prompts')->group(function (): void {
    Route::get('/', [PromptController::class, 'index'])->name('index');
    Route::get('/{slug}', [PromptController::class, 'show'])->name('show');
    Route::post('/{slug}/render', [PromptController::class, 'render'])->name('render');
});

Route::prefix('v1/orchestrator')->name('api.v1.orchestrator.')
    ->middleware(['throttle:60,1,orchestrator', AuthenticateSkillIntegration::class.':quality_token'])
    ->group(function (): void {
        Route::get('/snapshot', [OrchestratorController::class, 'snapshot'])->name('snapshot');
        Route::post('/prompt-discovery', [OrchestratorController::class, 'seedPrompts'])->name('prompt-discovery');
    });

Route::prefix('v1/today')->middleware(['throttle:60,1,today-ai', AuthenticateSkillIntegration::class.':today_token'])->group(function (): void {
    Route::get('/candidates', [TodayReviewController::class, 'candidates']);
    Route::get('/reviews', [TodayReviewController::class, 'index']);
    Route::post('/reviews', [TodayReviewController::class, 'store']);
});
