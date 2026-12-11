<?php

namespace App\Http\Resources\Api\Public\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PromptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'slug' => $this->slug, 'title' => $this->title, 'summary' => $this->summary,
            'category' => $this->category, 'language' => $this->language, 'compatible_tools' => $this->compatible_tools,
            'template' => $this->template, 'variables' => $this->variables,
            'sample_input' => $this->sample_input, 'sample_output' => $this->sample_output,
            'source' => ['name' => $this->source->name, 'url' => $this->source_url, 'license' => $this->source->license,
                'license_notice' => $this->source->license === 'MIT' ? $this->source->license_notes : null],
            'quality' => ['status' => $this->quality_status, 'report' => $this->quality_report, 'reviewed_at' => $this->quality_reviewed_at],
            'risk' => ['status' => $this->risk_status, 'report' => $this->risk_report, 'reviewed_at' => $this->risk_reviewed_at],
            'revision' => $this->revision, 'updated_at' => $this->updated_at,
        ];
    }
}
