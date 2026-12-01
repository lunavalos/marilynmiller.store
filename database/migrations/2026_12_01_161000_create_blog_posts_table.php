<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('category', 50)->default('nutrition');
            $table->string('title_en');
            $table->string('title_es')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->text('excerpt_es')->nullable();
            $table->longText('content_en')->nullable();
            $table->longText('content_es')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('visibility', 20)->default('public');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('seo_title_en')->nullable();
            $table->string('seo_title_es')->nullable();
            $table->text('seo_description_en')->nullable();
            $table->text('seo_description_es')->nullable();
            $table->string('seo_keywords')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['visibility', 'is_published', 'published_at']);
            $table->index('category');
        });

        Schema::create('blog_post_plan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blog_post_plan');
        Schema::dropIfExists('blog_posts');
    }
};
