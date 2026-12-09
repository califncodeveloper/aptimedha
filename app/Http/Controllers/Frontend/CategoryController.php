<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Category;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles public category browsing and topic taxonomy.
 */
class CategoryController
{
    /**
     * Display a listing of active categories.
     */
    public function index(): View
    {
        $categories = Category::active()
            ->ordered()
            ->with([
                'subjects' => fn ($q) => $q->active()->ordered(),
                'topics' => fn ($q) => $q->active()->ordered(),
            ])
            ->withCount([
                'questions' => fn ($q) => $q->active(),
            ])
            ->get();

        return view('frontend.categories.index', compact('categories'));
    }

    /**
     * Display the specified category with active subjects and topics.
     */
    public function show(string $category): View|RedirectResponse
    {
        // Enforce lowercase slug: 301 redirect if uppercase
        if ($category !== strtolower($category)) {
            return redirect()->route('categories.show', strtolower($category), 301);
        }

        // Backward compatibility: If numeric ID was requested, 301 redirect to canonical slug
        if (is_numeric($category)) {
            $cat = Category::active()->find((int) $category);
            if ($cat) {
                return redirect()->route('categories.show', $cat->slug, 301);
            }
            abort(404, 'Category not found.');
        }

        $cat = Category::where('slug', $category)
            ->active()
            ->with([
                'subjects' => fn ($q) => $q->active()->ordered()->with([
                    'topics' => fn ($tq) => $tq->active()->ordered(),
                ]),
                'topics' => fn ($q) => $q->whereNull('subject_id')->active()->ordered(),
            ])
            ->withCount([
                'questions' => fn ($q) => $q->active(),
            ])
            ->firstOrFail();

        return view('frontend.categories.show', ['category' => $cat]);
    }

    /**
     * Site search across active subjects (categories), units (subjects) and topics.
     * JSON for the live header search; a redirect to the best match for plain form submits.
     */
    public function search(Request $request): JsonResponse|RedirectResponse
    {
        $q = trim((string) $request->query('q', ''));
        $words = array_slice(array_filter(preg_split('/\s+/', mb_substr($q, 0, 100))), 0, 6);

        // Every word must appear in the name, so "profit loss" finds "Profit and Loss".
        $matchName = function ($query) use ($words) {
            foreach ($words as $word) {
                $query->where('name', 'like', '%' . addcslashes($word, '%_\\') . '%');
            }
        };
        $activeCategory = fn ($c) => $c->active();

        $results = collect();

        if ($words) {
            $results = $results->concat(Category::active()->where($matchName)->ordered()->take(5)->get()
                ->map(fn ($c) => ['type' => 'Subject', 'name' => $c->name, 'context' => 'All units & topics', 'url' => route('categories.show', $c->slug)]));

            $results = $results->concat(Subject::active()->where($matchName)->whereHas('category', $activeCategory)->with('category')->ordered()->take(5)->get()
                ->map(fn ($s) => ['type' => 'Unit', 'name' => $s->name, 'context' => $s->category->name, 'url' => route('categories.show', $s->category->slug) . '#unit-' . $s->slug]));

            $results = $results->concat(Topic::active()->where($matchName)->whereHas('category', $activeCategory)
                ->where(fn ($t) => $t->whereNull('subject_id')->orWhereHas('subject', fn ($s) => $s->active()))
                ->with('category')->ordered()->take(10)->get()
                ->map(fn ($t) => ['type' => 'Topic', 'name' => $t->name, 'context' => $t->category->name, 'url' => route('categories.topics.show', [$t->category->slug, $t->slug])]));
        }

        if ($request->wantsJson()) {
            return response()->json(['results' => $results->values()]);
        }

        // Prefer an exact topic name, then the first match of any kind.
        $best = $results->first(fn ($r) => $r['type'] === 'Topic' && strcasecmp($r['name'], $q) === 0) ?? $results->first();

        return $best
            ? redirect()->to($best['url'])
            : redirect()->route('categories.index')->with('error', $q === '' ? 'Please enter a subject, unit or topic to search.' : "No subjects, units or topics match \"{$q}\".");
    }
}
