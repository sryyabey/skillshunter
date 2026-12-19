<?php

namespace App\Http\Controllers;

use App\Models\TodayReview;
use Illuminate\View\View;

class TodayController extends Controller
{
    public function index(): View
    {
        $reviews = TodayReview::visible()->with(['skill', 'prompt'])->orderByDesc('review_date')->orderBy('kind')->orderBy('slot')->paginate(20);

        return view('today.index', compact('reviews'));
    }

    public function show(TodayReview $review): View
    {
        abort_unless(TodayReview::visible()->whereKey($review->id)->exists(), 404);
        $review->load(['skill', 'prompt']);

        return view('today.show', compact('review'));
    }
}
