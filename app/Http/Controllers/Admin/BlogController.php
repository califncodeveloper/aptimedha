<?php

namespace App\Http\Controllers\Admin;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\User;
use App\Services\CloudinaryService;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Handles CRUD operations and publishing workflow for blog posts in the admin & blog editor panel.
 */
class BlogController
{
    public function __construct(
        protected ?CloudinaryService $cloudinaryService = null
    ) {}

    protected function getCloudinaryService(): CloudinaryService
    {
        return $this->cloudinaryService ?? app(CloudinaryService::class);
    }

    /**
     * Ensure Blog Editors can only access/modify their own articles.
     */
    protected function authorizeBlogAccess(Request $request, Blog $blog): void
    {
        $user = $request->user();
        if ($user && $user->isBlogEditor() && (int) $blog->author_id !== (int) $user->id) {
            abort(403, 'You are only permitted to access and manage your own articles.');
        }
    }

    /**
     * Return allowed article statuses for the authenticated user.
     *
     * @return list<string>
     */
    protected function allowedStatusesFor(User $user): array
    {
        if ($user->isAdmin() || $user->canPublishBlogsDirectly()) {
            return ['draft', 'pending_approval', 'published', 'archived'];
        }

        return ['draft', 'pending_approval'];
    }

    /**
     * Display a listing of blog posts.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $baseQuery = Blog::query();

        if ($user && $user->isBlogEditor()) {
            $baseQuery->where('author_id', $user->id);
        }

        $query = (clone $baseQuery)->with(['category', 'author', 'approver']);

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                  ->orWhere('excerpt', 'like', $term)
                  ->orWhere('author_name', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('blog_category_id', $request->category);
        }

        $blogs = $query->latest('id')->paginate(15)->withQueryString();
        $categories = BlogCategory::orderBy('name')->get();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('status', 'published')->count(),
            'pending_approval' => (clone $baseQuery)->where('status', 'pending_approval')->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'views' => (int) (clone $baseQuery)->sum('views_count'),
        ];

        return view('admin.blogs.index', compact('blogs', 'categories', 'stats'));
    }

    /**
     * Show the form for creating a new blog post.
     */
    public function create(): View
    {
        $categories = BlogCategory::orderBy('name')->get();

        return view('admin.blogs.create', compact('categories'));
    }

    /**
     * Store a newly created blog post.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->isBlogEditor() && $user->requiresBlogApproval() && $request->input('status') === 'published') {
            abort(403, 'Administrator approval is required before you can publish articles.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:blogs,slug'],
            'blog_category_id' => ['nullable', 'exists:blog_categories,id'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in($this->allowedStatusesFor($user))],
            'published_at' => ['nullable', 'date'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string'],
            'featured_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Generate slug
        if (empty($validated['slug'])) {
            $validated['slug'] = Blog::generateUniqueSlug($validated['title']);
        } else {
            $baseSlug = Str::slug($validated['slug']);
            $validated['slug'] = Blog::where('slug', $baseSlug)->exists()
                ? Blog::generateUniqueSlug($baseSlug)
                : $baseSlug;
        }

        // Publication / approval workflow timestamp logic
        if ($validated['status'] === 'pending_approval') {
            $validated['submitted_at'] = now();
            $validated['published_at'] = null;
        } elseif ($validated['status'] === 'published') {
            if (empty($validated['published_at'])) {
                $validated['published_at'] = now();
            }
            if ($user->isAdmin()) {
                $validated['approved_by'] = $user->id;
                $validated['approved_at'] = now();
            }
        }

        // Rich-text HTML sanitization
        $validated['body'] = HtmlSanitizer::clean($validated['body']);

        // Author attribution
        $validated['author_id'] = Auth::id() ?? 1;

        // Image upload handling
        if ($request->hasFile('featured_image')) {
            $validated['featured_image'] = $this->uploadFeaturedImage($request->file('featured_image'));
        }

        $blog = Blog::create($validated);

        $message = match ($blog->status) {
            'pending_approval' => 'Article "' . $blog->title . '" submitted for administrator approval.',
            'published' => 'Article "' . $blog->title . '" published successfully.',
            default => 'Article "' . $blog->title . '" saved as draft.',
        };

        return redirect()->route('admin.blogs.index')
            ->with('success', $message);
    }

    /**
     * Show the form for editing the specified blog post.
     */
    public function edit(Request $request, Blog $blog): View
    {
        $this->authorizeBlogAccess($request, $blog);

        $categories = BlogCategory::orderBy('name')->get();

        return view('admin.blogs.edit', compact('blog', 'categories'));
    }

    /**
     * Update the specified blog post.
     */
    public function update(Request $request, Blog $blog): RedirectResponse
    {
        $this->authorizeBlogAccess($request, $blog);
        $user = $request->user();

        if ($user && $user->isBlogEditor() && $user->requiresBlogApproval() && $request->input('status') === 'published') {
            abort(403, 'Administrator approval is required before you can publish articles.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('blogs', 'slug')->ignore($blog->id)],
            'blog_category_id' => ['nullable', 'exists:blog_categories,id'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in($this->allowedStatusesFor($user))],
            'published_at' => ['nullable', 'date'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string'],
            'featured_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_featured_image' => ['nullable', 'boolean'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Generate / sanitize slug
        if (empty($validated['slug'])) {
            $validated['slug'] = Blog::generateUniqueSlug($validated['title'], $blog->id);
        } else {
            $baseSlug = Str::slug($validated['slug']);
            $validated['slug'] = Blog::where('slug', $baseSlug)->where('id', '!=', $blog->id)->exists()
                ? Blog::generateUniqueSlug($baseSlug, $blog->id)
                : $baseSlug;
        }

        // Publication / approval workflow date logic
        if ($validated['status'] === 'pending_approval') {
            $validated['submitted_at'] = now();
            $validated['rejection_note'] = null;
            $validated['published_at'] = null;
        } elseif ($validated['status'] === 'published') {
            if (empty($validated['published_at'])) {
                $validated['published_at'] = $blog->published_at ?? now();
            }
            if ($user->isAdmin()) {
                $validated['approved_by'] = $user->id;
                $validated['approved_at'] = now();
            }
            $validated['rejection_note'] = null;
        }

        // Sanitize rich-text HTML
        $validated['body'] = HtmlSanitizer::clean($validated['body']);

        // Handle image removal
        if ($request->boolean('remove_featured_image')) {
            $this->deleteFeaturedImageIfUnreferenced($blog->featured_image, $blog->id);
            $validated['featured_image'] = null;
        }

        // Handle image replacement
        if ($request->hasFile('featured_image')) {
            $this->deleteFeaturedImageIfUnreferenced($blog->featured_image, $blog->id);
            $validated['featured_image'] = $this->uploadFeaturedImage($request->file('featured_image'));
        }

        $blog->update($validated);

        return redirect()->route('admin.blogs.index')
            ->with('success', 'Article "' . $blog->title . '" updated successfully.');
    }

    /**
     * Remove the specified blog post.
     */
    public function destroy(Request $request, Blog $blog): RedirectResponse
    {
        $this->authorizeBlogAccess($request, $blog);

        $title = $blog->title;

        // Safely delete image if not referenced elsewhere
        $this->deleteFeaturedImageIfUnreferenced($blog->featured_image, $blog->id);

        $blog->delete();

        return redirect()->route('admin.blogs.index')
            ->with('success', 'Article "' . $title . '" deleted successfully.');
    }

    /**
     * Upload an embedded image for Quill editor inside blog content.
     */
    public function uploadEmbeddedImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
        ]);

        $file = $request->file('image');

        $cloudinary = $this->getCloudinaryService();
        if ($cloudinary->isConfigured()) {
            $result = $cloudinary->uploadImage($file, CloudinaryService::FOLDER_BLOGS_CONTENT);
            if (!empty($result['success']) && !empty($result['secure_url'])) {
                return response()->json([
                    'success' => true,
                    'url' => $result['secure_url'],
                    'public_id' => $result['public_id'],
                ]);
            }
        }

        // Fallback to local storage if Cloudinary is not configured or upload fails
        $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('blogs/content', $filename, 'public');

        return response()->json([
            'success' => true,
            'url' => Storage::disk('public')->url($path),
            'public_id' => $path,
        ]);
    }

    /**
     * Upload featured image with Cloudinary and local fallback.
     */
    protected function uploadFeaturedImage($file): string
    {
        $cloudinary = $this->getCloudinaryService();
        if ($cloudinary->isConfigured()) {
            $result = $cloudinary->uploadImage($file, CloudinaryService::FOLDER_BLOGS_FEATURED);
            if (!empty($result['success']) && !empty($result['secure_url'])) {
                return $result['secure_url'];
            }
        }

        $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
        return $file->storeAs('blogs', $filename, 'public');
    }

    /**
     * Delete a featured image if no other article references it.
     */
    protected function deleteFeaturedImageIfUnreferenced(?string $imagePath, ?int $excludeBlogId = null): void
    {
        if (empty($imagePath)) {
            return;
        }

        $isStillInUse = Blog::when($excludeBlogId, fn ($q) => $q->where('id', '!=', $excludeBlogId))
            ->where('featured_image', $imagePath)
            ->exists();

        if ($isStillInUse) {
            return;
        }

        // Cloudinary asset
        $cloudinary = $this->getCloudinaryService();
        $publicId = $cloudinary->getPublicId($imagePath);
        if ($publicId && (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://') || str_starts_with($imagePath, 'aptimedha/'))) {
            if ($cloudinary->isConfigured()) {
                $cloudinary->deleteAsset($publicId);
            }
            return;
        }

        // Local storage asset
        if (Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    /**
     * Submit a draft article for administrator approval.
     */
    public function submitForApproval(Request $request, Blog $blog): RedirectResponse
    {
        $this->authorizeBlogAccess($request, $blog);

        $blog->update([
            'status' => 'pending_approval',
            'submitted_at' => now(),
            'rejection_note' => null,
            'published_at' => null,
        ]);

        return back()->with('success', 'Article "' . $blog->title . '" has been submitted for administrator approval.');
    }

    /**
     * Approve and publish a submitted article (Administrator only).
     */
    public function approve(Request $request, Blog $blog): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Only administrators can approve and publish articles.');
        }

        $blog->update([
            'status' => 'published',
            'published_at' => $blog->published_at ?? now(),
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_note' => null,
        ]);

        return back()->with('success', 'Article "' . $blog->title . '" approved and published successfully.');
    }

    /**
     * Return a submitted article to draft with optional feedback (Administrator only).
     */
    public function reject(Request $request, Blog $blog): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Only administrators can return submitted articles for revision.');
        }

        $validated = $request->validate([
            'rejection_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $blog->update([
            'status' => 'draft',
            'rejection_note' => $validated['rejection_note'] ?? null,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return back()->with('success', 'Article "' . $blog->title . '" returned to draft for revision.');
    }

    /**
     * Toggle status between published and draft.
     */
    public function toggleStatus(Request $request, Blog $blog): RedirectResponse
    {
        $this->authorizeBlogAccess($request, $blog);
        $user = $request->user();

        if ($blog->status === 'published') {
            $blog->update(['status' => 'draft']);
            $msg = 'Article "' . $blog->title . '" unpublished (moved to Draft).';
        } else {
            if (! $user || ! $user->canPublishBlogsDirectly()) {
                abort(403, 'Administrator approval is required before publishing this article.');
            }

            $blog->update([
                'status' => 'published',
                'published_at' => $blog->published_at ?? now(),
                'approved_by' => $user->isAdmin() ? $user->id : $blog->approved_by,
                'approved_at' => $user->isAdmin() ? now() : $blog->approved_at,
                'rejection_note' => null,
            ]);
            $msg = 'Article "' . $blog->title . '" published successfully.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Preview article for administrators and article owners.
     */
    public function preview(Request $request, Blog $blog): View
    {
        $this->authorizeBlogAccess($request, $blog);

        $blog->load(['category', 'author']);

        $relatedPosts = Blog::where('id', '!=', $blog->id)
            ->where('status', 'published')
            ->latest('id')
            ->take(3)
            ->get();

        return view('admin.blogs.preview', compact('blog', 'relatedPosts'));
    }
}
