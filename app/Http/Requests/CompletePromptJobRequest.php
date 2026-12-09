<?php

namespace App\Http\Requests;

use App\Models\Prompt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompletePromptJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'lease_token' => ['required', 'string', 'size:64'],
            'status' => ['required', 'in:running,completed,failed'],
            'error' => ['required_if:status,failed', 'nullable', 'string', 'max:2000'],
            'retryable' => ['sometimes', 'boolean'],
        ];
        if ($this->input('status') !== 'completed') {
            return $rules;
        }
        if ($this->route('stage') === 'discovery') {
            return $rules + [
                'candidates' => ['present', 'array', 'list', 'max:100'],
                'candidates.*' => ['array:external_id,source_url,title,category,language,summary,template,variables,compatible_tools,sample_input,sample_output'],
                'candidates.*.external_id' => ['required', 'string', 'max:160'],
                'candidates.*.source_url' => ['required', 'url:https', 'max:2048'],
                'candidates.*.title' => ['required', 'string', 'max:160'],
                'candidates.*.category' => ['required', Rule::in(array_keys(Prompt::CATEGORIES))],
                'candidates.*.language' => ['required', 'string', 'regex:/^[a-z]{2,3}(?:-[A-Z]{2})?$/'],
                'candidates.*.summary' => ['required', 'string', 'max:2000'],
                'candidates.*.template' => ['required', 'string', 'min:20', 'max:50000'],
                'candidates.*.variables' => ['present', 'array', 'list', 'max:30'],
                'candidates.*.variables.*' => ['array:name,label,default,required'],
                'candidates.*.variables.*.name' => ['required', 'regex:/^[a-z][a-z0-9_]{0,49}$/'],
                'candidates.*.variables.*.label' => ['required', 'string', 'max:100'],
                'candidates.*.variables.*.default' => ['nullable', 'string', 'max:2000'],
                'candidates.*.variables.*.required' => ['required', 'boolean'],
                'candidates.*.compatible_tools' => ['present', 'array', 'list', 'max:10'],
                'candidates.*.compatible_tools.*' => ['string', 'max:100'],
                'candidates.*.sample_input' => ['nullable', 'string', 'max:10000'],
                'candidates.*.sample_output' => ['nullable', 'string', 'max:50000'],
            ];
        }
        $report = [
            'report' => ['required', 'array:verdict,summary,findings,model,test_method,evidence'],
            'report.verdict' => ['required', $this->route('stage') === 'quality' ? 'in:passed,rejected' : 'in:low,medium,high,blocked'],
            'report.summary' => ['required', 'string', 'max:3000'],
            'report.findings' => ['present', 'array', 'list', 'max:30'],
            'report.findings.*' => ['string', 'max:2000'],
            'report.model' => ['required', 'string', 'max:100'],
            'report.test_method' => ['required', 'in:review_only,execution'],
            'report.evidence' => ['required_if:report.test_method,execution', 'nullable', 'string', 'max:5000'],
        ];

        return $rules + $report;
    }
}
