<?php

namespace App\Http\Controllers;

use App\Models\TodayReview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TodayController extends Controller
{
    public function index(Request $request): View
    {
        $today = now('Europe/Istanbul')->toDateString();
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today]]);
        $selectedDate = $data['date'] ?? null;
        $reviews = TodayReview::visible()->with(['skill', 'prompt'])
            ->when($selectedDate, fn ($query) => $query->whereDate('review_date', $selectedDate))
            ->orderByDesc('review_date')->orderBy('kind')->orderBy('slot')->paginate(20)
            ->appends(array_filter(['date' => $selectedDate]));

        return view('today.index', compact('reviews', 'selectedDate', 'today'));
    }

    public function show(TodayReview $review): View
    {
        abort_unless(TodayReview::visible()->whereKey($review->id)->exists(), 404);
        $review->load(['skill', 'prompt']);

        return view('today.show', compact('review'));
    }
}
