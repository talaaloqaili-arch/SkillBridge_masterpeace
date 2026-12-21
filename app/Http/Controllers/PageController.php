<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exchange;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'skill' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:offer,request'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $category = isset($filters['category'])
            ? Category::query()->get(['id', 'name'])->first(fn (Category $item) => $item->slug === $filters['category'])
            : null;
        $skill = isset($filters['skill'])
            ? Skill::query()->get(['id', 'name'])->first(fn (Skill $item) => $item->slug === $filters['skill'])
            : null;

        $cardRelations = [
            'user' => fn ($query) => $query
                ->withAvg('reviewsReceived', 'rating')
                ->withCount('reviewsReceived')
                ->with('latestReviewReceived.reviewer'),
            'skill.category',
        ];

        $popular = SkillListing::active()->with($cardRelations)
            ->whereHas('user', fn ($q) => $q->active())->latest()->take(4)->get();
        $exploreCategories = Category::query()
            ->with(['skills' => fn ($q) => $q
                ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->withCount(['listings' => fn ($q) => $q->active()])
                ->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn (Category $item) => $item->skills->isNotEmpty());
        $listings = SkillListing::query()
            ->active()
            ->whereHas('user', fn ($q) => $q->active())
            ->with($cardRelations)
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('skill', fn ($q) => $q->where('name', 'like', "%{$search}%"))))
            ->when($filters['category'] ?? null, fn ($q) => $q->whereHas('skill.category', fn ($q) => $category
                ? $q->whereKey($category->id)
                : $q->whereRaw('1 = 0')))
            ->when($filters['skill'] ?? null, fn ($q) => $q->whereHas('skill', fn ($q) => $skill
                ? $q->whereKey($skill->id)
                : $q->whereRaw('1 = 0')))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('listing_type', $type))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->fragment('listings');

        return view('pages.home', [
            'popular' => $popular,
            'categories' => Category::withCount('skills')->orderBy('name')->get(),
            'exploreCategories' => $exploreCategories,
            'search' => $search,
            'listings' => $listings,
            'filters' => $filters,
            'listingCategories' => Category::orderBy('name')->get(['name']),
            'currentSkill' => $skill,
            'stats' => [
                'students' => User::students()->active()->count(),
                'listings' => SkillListing::active()->count(),
                'exchanges' => Exchange::whereIn('status', [Exchange::ACTIVE, Exchange::COMPLETED])->count(),
            ],
        ]);
    }

    public function about(): RedirectResponse
    {
        return redirect()->to(route('home').'#about');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function how(): RedirectResponse
    {
        return redirect()->to(route('home').'#how-it-works');
    }

    public function exploreRedirect(Request $request): RedirectResponse
    {
        return $this->redirectToLandingSection($request, 'explore');
    }

    public function listingsRedirect(Request $request): RedirectResponse
    {
        return $this->redirectToLandingSection($request, 'listings');
    }

    public function assistant()
    {
        return view('pages.assistant');
    }

    private function redirectToLandingSection(Request $request, string $section): RedirectResponse
    {
        $query = http_build_query($request->query());
        $url = route('home').($query === '' ? '' : '?'.$query);

        return redirect()->to($url.'#'.$section);
    }
}
