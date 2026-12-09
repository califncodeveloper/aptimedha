<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Blog Editor role, per-editor approval setting and admin password change (PDF item 2).
 */
class BlogEditorWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Editor Article',
            'body' => '<p>Article body.</p>',
            'status' => 'draft',
        ], $overrides);
    }

    public function test_blog_editor_portal_login_accepts_only_blog_editors(): void
    {
        User::factory()->blogEditor()->create(['email' => 'editor@example.com', 'password' => Hash::make('Secret123')]);
        User::factory()->create(['email' => 'student@example.com', 'password' => Hash::make('Secret123')]);

        $this->post(route('blog-editor.login.submit'), ['email' => 'student@example.com', 'password' => 'Secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('blog-editor.login.submit'), ['email' => 'editor@example.com', 'password' => 'Secret123'])
            ->assertRedirect(route('admin.blogs.index'));
        $this->assertAuthenticated();
    }

    public function test_blog_editor_can_only_reach_blog_management(): void
    {
        $editor = User::factory()->blogEditor()->create();

        $this->actingAs($editor)->get(route('admin.blogs.index'))->assertOk();
        $this->actingAs($editor)->get(route('admin.blogs.create'))->assertOk();

        foreach (['admin.dashboard', 'admin.mcqs.index', 'admin.categories.index', 'admin.users.index', 'admin.settings.index', 'admin.placement.index', 'admin.mcqs.import.form'] as $route) {
            $this->actingAs($editor)->get(route($route))->assertForbidden();
        }
    }

    public function test_editor_requiring_approval_cannot_publish_but_can_submit(): void
    {
        $editor = User::factory()->blogEditor(requiresApproval: true)->create();

        $this->actingAs($editor)->post(route('admin.blogs.store'), $this->article(['status' => 'published']))->assertForbidden();
        $this->assertDatabaseCount('blogs', 0);

        $this->actingAs($editor)->post(route('admin.blogs.store'), $this->article())->assertRedirect();
        $blog = Blog::firstOrFail();
        $this->assertSame('draft', $blog->status);
        $this->assertSame($editor->id, $blog->author_id);

        $this->actingAs($editor)->patch(route('admin.blogs.submit-approval', $blog))->assertRedirect();
        $this->assertSame('pending_approval', $blog->fresh()->status);

        $this->actingAs($editor)->patch(route('admin.blogs.toggle-status', $blog))->assertForbidden();
        $this->actingAs($editor)->patch(route('admin.blogs.approve', $blog))->assertForbidden();
        $this->assertSame('pending_approval', $blog->fresh()->status);

        // Pending articles are not public.
        $this->get(route('blog.show', $blog->slug))->assertNotFound();
    }

    public function test_admin_approves_or_returns_submitted_articles(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->blogEditor()->create();
        $blog = Blog::create(['author_id' => $editor->id, 'title' => 'Pending One', 'slug' => 'pending-one', 'body' => '<p>x</p>', 'status' => 'pending_approval']);

        $this->actingAs($admin)->patch(route('admin.blogs.reject', $blog), ['rejection_note' => 'Add examples'])->assertRedirect();
        $this->assertSame('draft', $blog->fresh()->status);
        $this->assertSame('Add examples', $blog->fresh()->rejection_note);

        $blog->update(['status' => 'pending_approval']);
        $this->actingAs($admin)->patch(route('admin.blogs.approve', $blog))->assertRedirect();
        $fresh = $blog->fresh();
        $this->assertSame('published', $fresh->status);
        $this->assertSame($admin->id, $fresh->approved_by);
        $this->assertNull($fresh->rejection_note);

        $this->get(route('blog.show', 'pending-one'))->assertOk();
    }

    public function test_editor_without_approval_requirement_can_publish_directly(): void
    {
        $editor = User::factory()->blogEditor(requiresApproval: false)->create();

        $this->actingAs($editor)->post(route('admin.blogs.store'), $this->article(['status' => 'published', 'slug' => 'direct-post']))->assertRedirect();

        $this->assertSame('published', Blog::where('slug', 'direct-post')->value('status'));
        $this->get(route('blog.show', 'direct-post'))->assertOk();
    }

    public function test_editor_cannot_touch_other_authors_articles_and_sees_only_own(): void
    {
        $editor = User::factory()->blogEditor()->create();
        $other = User::factory()->admin()->create();
        $foreign = Blog::create(['author_id' => $other->id, 'title' => 'Admin Secret Draft', 'slug' => 'admin-draft', 'body' => '<p>x</p>', 'status' => 'draft']);

        $this->actingAs($editor)->get(route('admin.blogs.edit', $foreign))->assertForbidden();
        $this->actingAs($editor)->put(route('admin.blogs.update', $foreign), $this->article())->assertForbidden();
        $this->actingAs($editor)->delete(route('admin.blogs.destroy', $foreign))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.blogs.index'))->assertOk()->assertDontSee('Admin Secret Draft');

        $this->assertDatabaseHas('blogs', ['id' => $foreign->id, 'title' => 'Admin Secret Draft']);
    }

    public function test_admin_toggles_per_editor_approval_setting(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->blogEditor(requiresApproval: true)->create();

        $this->actingAs($admin)->patch(route('admin.users.toggle-blog-approval', $editor))->assertRedirect();
        $this->assertFalse($editor->fresh()->requiresBlogApproval());

        $this->actingAs($admin)->patch(route('admin.users.toggle-blog-approval', $editor))->assertRedirect();
        $this->assertTrue($editor->fresh()->requiresBlogApproval());

        $this->actingAs($editor)->patch(route('admin.users.toggle-blog-approval', $editor))->assertForbidden();
    }

    public function test_admin_can_create_blog_editor_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Editor',
            'username' => 'new_editor',
            'email' => 'new.editor@example.com',
            'password' => 'Editor1234',
            'password_confirmation' => 'Editor1234',
            'role' => 'blog_editor',
            'requires_blog_approval' => '0',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'new.editor@example.com')->firstOrFail();
        $this->assertTrue($created->isBlogEditor());
        $this->assertFalse($created->requiresBlogApproval());
    }

    public function test_admin_password_change_requires_correct_current_password(): void
    {
        $admin = User::factory()->admin()->create(['password' => Hash::make('OldPass123')]);

        $this->actingAs($admin)->get(route('admin.users.password.edit'))->assertOk();

        $this->actingAs($admin)->put(route('admin.users.password.update'), [
            'current_password' => 'WrongPass1',
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($admin)->put(route('admin.users.password.update'), [
            'current_password' => 'OldPass123',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)->put(route('admin.users.password.update'), [
            'current_password' => 'OldPass123',
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ])->assertRedirect(route('admin.users.password.edit'));

        $this->assertTrue(Hash::check('NewPass456', $admin->fresh()->password));
    }
}
