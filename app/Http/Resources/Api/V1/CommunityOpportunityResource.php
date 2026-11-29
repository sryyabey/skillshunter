<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunityOpportunityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'community_source_id' => $this->community_source_id,
            'url' => $this->url, 'title' => $this->title, 'body' => $this->body,
            'posted_at' => $this->posted_at->toIso8601String(), 'fetched_at' => $this->fetched_at->toIso8601String(),
            'status' => $this->status, 'attempts' => $this->attempts, 'analysis' => $this->analysis,
            'draft_text' => $this->draft_text, 'model' => $this->model, 'matched_skill_id' => $this->matched_skill_id,
            'error' => $this->error, 'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'review_note' => $this->review_note, 'shared_url' => $this->shared_url,
            'shared_at' => $this->shared_at?->toIso8601String(),
        ];
    }
}
