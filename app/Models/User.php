<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'requires_blog_approval' => 'boolean',
        ];
    }

    /**
     * Check if the user has admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Accessor for isAdmin attribute.
     */
    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Check if the user has blog editor role.
     */
    public function isBlogEditor(): bool
    {
        return $this->role === UserRole::BlogEditor;
    }

    /**
     * Accessor for isBlogEditor attribute.
     */
    public function getIsBlogEditorAttribute(): bool
    {
        return $this->isBlogEditor();
    }

    /**
     * Check if the user can access Blog Management (Admin or Blog Editor).
     */
    public function canManageBlogs(): bool
    {
        return $this->isAdmin() || $this->isBlogEditor();
    }

    /**
     * Check if this blog editor requires administrator approval before publishing.
     */
    public function requiresBlogApproval(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        return $this->requires_blog_approval ?? true;
    }

    /**
     * Check if this user can publish blog articles directly without approval.
     */
    public function canPublishBlogsDirectly(): bool
    {
        return $this->isAdmin() || ($this->isBlogEditor() && ! $this->requiresBlogApproval());
    }

    /**
     * Check if the user has the given role.
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    /**
     * User's bookmarks.
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * Bookmarked questions relation.
     */
    public function bookmarkedQuestions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'bookmarks')->withPivot('created_at');
    }

    /**
     * User's discussions.
     */
    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    /**
     * User's submitted question reports.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(QuestionReport::class);
    }

    /**
     * User's authored blog articles.
     */
    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class, 'author_id');
    }

    /**
     * User's linked OAuth / social identity providers.
     */
    public function providers(): HasMany
    {
        return $this->hasMany(UserProvider::class);
    }
}
