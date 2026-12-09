<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add per-editor blog approval setting to users and approval workflow fields to blogs.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('requires_blog_approval')->default(true)->after('role');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->string('status', 50)->default('draft')->change();
            $table->timestamp('submitted_at')->nullable()->after('published_at');
            $table->foreignId('approved_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_note')->nullable()->after('approved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['submitted_at', 'approved_at', 'rejection_note']);
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('requires_blog_approval');
        });
    }
};
