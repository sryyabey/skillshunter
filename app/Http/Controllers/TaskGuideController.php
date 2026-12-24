<?php

namespace App\Http\Controllers;

use App\Models\TaskGuide;
use Illuminate\View\View;

class TaskGuideController extends Controller
{
    public function index(): View
    {
        return view('tasks.index', ['guides' => TaskGuide::published()->orderBy('title')->get()]);
    }

    public function show(string $slug): View
    {
        $guide = TaskGuide::published()->where('slug', $slug)->firstOrFail();

        return view('tasks.show', ['guide' => $guide, 'choices' => $guide->choices()]);
    }
}
