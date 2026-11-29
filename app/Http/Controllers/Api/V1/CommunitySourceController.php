<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CommunitySource;
use Illuminate\Http\JsonResponse;

class CommunitySourceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(CommunitySource::query()
            ->where('is_active', true)->where('access_approved', true)
            ->where('promotion_policy', '!=', 'prohibited')->orderBy('id')->paginate(50));
    }

    public function capabilities(): JsonResponse
    {
        return response()->json([
            'api_version' => 1, 'model' => config('community.model'), 'automatic_posting' => false,
            'max_attempts' => 3, 'lease_minutes' => 20, 'max_body_chars' => 30000,
            'product' => config('community.product'),
        ]);
    }
}
