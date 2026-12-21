<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Skill;
use App\Models\SkillListing;
use Illuminate\Http\Request;

class ExploreController extends Controller
{
    /** Explore Skills: every category with its skills and active listing counts. */
    public function skills(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $categories = Category::query()
            ->with(['skills' => fn ($q) => $q
                ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->withCount(['listings' => fn ($q) => $q->active()])
                ->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn ($category) => $category->skills->isNotEmpty());

        return view('explore.skills', compact('categories', 'search'));
    }

    /** Browse Skill Listings with search + filters. */
    public function listings(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'skill' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:offer,request'],
        ]);
        $category = isset($filters['category'])
            ? Category::query()->get(['id', 'name'])->first(fn (Category $item) => $item->slug === $filters['category'])
            : null;
        $skill = isset($filters['skill'])
            ? Skill::query()->get(['id', 'name'])->first(fn (Skill $item) => $item->slug === $filters['skill'])
            : null;

        $listings = SkillListing::query()
            ->active()
            ->whereHas('user', fn ($q) => $q->active())
            ->with(['user', 'skill.category'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhereHas('skill', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->when($filters['category'] ?? null, fn ($q) => $q->whereHas('skill.category', fn ($q) => $category
                ? $q->whereKey($category->id)
                : $q->whereRaw('1 = 0')))
            ->when($filters['skill'] ?? null, fn ($q) => $q->whereHas('skill', fn ($q) => $skill
                ? $q->whereKey($skill->id)
                : $q->whereRaw('1 = 0')))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('listing_type', $type))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('explore.listings', [
            'listings' => $listings,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(['name']),
            'currentSkill' => $skill,
        ]);
    }

    public function show(Request $request, SkillListing $listing)
    {
        $listing->load(['user' => fn ($q) => $q->withAvg('reviewsReceived', 'rating')->withCount('reviewsReceived'), 'skill.category']);
        $user = $request->user();
        $canSeeHidden = $user && ($user->id === $listing->user_id || $user->isAdmin());
        abort_if((! $listing->user->is_active || ! $listing->isActive()) && ! $canSeeHidden, 404);

        return view('explore.show', [
            'listing' => $listing,
            'mySkills' => $user ? $user->knownSkills()->with('category')->orderBy('name')->get() : collect(),
            'openExchange' => $user ? $listing->exchanges()->where('requester_id', $user->id)
                ->whereIn('status', ['pending', 'active'])->first() : null,
        ]);
    }
}
