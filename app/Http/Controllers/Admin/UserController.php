<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Handles user management in the admin panel with real database records.
 */
class UserController
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = trim((string) $request->input('role', ''));

        $query = User::query()
            ->withCount(['bookmarks', 'discussions', 'reports', 'blogs']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        $users = $query->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalUsers = User::count();
        $adminCount = User::where('role', UserRole::Admin->value)->count();
        $blogEditorCount = User::where('role', UserRole::BlogEditor->value)->count();
        $studentCount = User::where('role', UserRole::User->value)->count();

        return view('admin.users.index', compact(
            'users',
            'search',
            'roleFilter',
            'totalUsers',
            'adminCount',
            'blogEditorCount',
            'studentCount'
        ));
    }

    /**
     * Show the form for creating a new user / blog editor account.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created user / blog editor account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'requires_blog_approval' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
        ]);

        $role = $validated['role'] instanceof UserRole ? $validated['role'] : UserRole::from($validated['role']);
        $user->role = $role;
        $user->requires_blog_approval = $role === UserRole::BlogEditor
            ? $request->boolean('requires_blog_approval', true)
            : ($role === UserRole::Admin ? false : true);
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$user->name}' ({$role->label()}) was successfully created.");
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): View
    {
        $user->loadCount(['bookmarks', 'discussions', 'reports', 'blogs']);

        $recentDiscussions = $user->discussions()
            ->with('question')
            ->latest('id')
            ->take(5)
            ->get();

        $recentReports = $user->reports()
            ->with('question')
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.users.show', compact('user', 'recentDiscussions', 'recentReports'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'requires_blog_approval' => ['nullable', 'boolean'],
            'new_password' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => strtolower(trim($validated['email'])),
        ]);

        $role = $validated['role'] instanceof UserRole ? $validated['role'] : UserRole::from($validated['role']);
        $user->role = $role;

        if ($role === UserRole::BlogEditor) {
            $user->requires_blog_approval = $request->boolean('requires_blog_approval', true);
        } elseif ($role === UserRole::Admin) {
            $user->requires_blog_approval = false;
        }

        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$user->name}' was successfully updated.");
    }

    /**
     * Toggle individual article approval requirement for a Blog Editor.
     */
    public function toggleBlogApproval(User $user): RedirectResponse
    {
        if (! $user->isBlogEditor()) {
            return back()->with('error', 'Approval requirement settings apply only to Blog Editor accounts.');
        }

        $user->requires_blog_approval = ! $user->requiresBlogApproval();
        $user->save();

        $statusLabel = $user->requires_blog_approval
            ? 'Approval Required (admin review needed before publishing)'
            : 'Approval Not Required (direct publishing enabled)';

        return back()->with('success', "Updated '{$user->name}' setting: {$statusLabel}.");
    }

    /**
     * Show the Admin Password Management form.
     */
    public function showPasswordForm(Request $request): View
    {
        return view('admin.users.password', [
            'admin' => $request->user(),
        ]);
    }

    /**
     * Securely update the authenticated administrator's login password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        $admin = $request->user();
        $admin->password = Hash::make($validated['password']);
        $admin->save();

        $request->session()->regenerate();

        return redirect()->route('admin.users.password.edit')
            ->with('success', 'Your administrator password has been securely updated.');
    }

    /**
     * Remove the specified user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user() && $request->user()->id === $user->id) {
            return back()->with('error', 'You cannot delete your own administrative account.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$userName}' was successfully removed.");
    }
}
