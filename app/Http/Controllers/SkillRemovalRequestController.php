<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Models\SkillRemovalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SkillRemovalRequestController extends Controller
{
    public function create(Request $request): View
    {
        return view('removal-request', ['skillSlug' => $request->query('skill', '')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'skill_slug' => ['required', 'string', 'max:2048'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'reason' => ['required', 'string', 'max:3000'],
        ]);
        $slug = trim($data['skill_slug']);
        if (str_contains($slug, '://')) {
            $url = parse_url($slug);
            if ($url === false || ! in_array($url['scheme'] ?? '', ['http', 'https'], true)
                || strcasecmp($url['host'] ?? '', $request->getHost()) !== 0
                || ! preg_match('~^/skills/([^/]+)/*$~', $url['path'] ?? '', $matches)) {
                return back()->withErrors(['skill_slug' => 'Enter a skill page URL from this site or a skill slug.'])->withInput();
            }
            $slug = rawurldecode($matches[1]);
        }
        $skill = Skill::published()->where('slug', $slug)->first();
        if (! $skill) {
            return back()->withErrors(['skill_slug' => 'Enter the slug of a published skill.'])->withInput();
        }
        $data['skill_slug'] = $skill->slug;
        SkillRemovalRequest::create($data + ['skill_id' => $skill->id, 'skill_title' => $skill->title]);

        return redirect()->route('skill-removal.create')->with('status', 'Your request has been received and will be reviewed.');
    }
}
