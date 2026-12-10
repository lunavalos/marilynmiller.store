<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('name_es');
            $table->string('landing_eyebrow_en')->nullable()->after('description_es');
            $table->string('landing_eyebrow_es')->nullable()->after('landing_eyebrow_en');
            $table->string('landing_cta_text_en')->nullable()->after('landing_eyebrow_es');
            $table->string('landing_cta_text_es')->nullable()->after('landing_cta_text_en');
            $table->string('landing_hero_image')->nullable()->after('landing_cta_text_es');
            $table->json('faqs')->nullable()->after('features');
        });

        // Backfill unique slugs for existing plans
        $existingPlans = DB::table('plans')->select('id', 'name_en')->orderBy('id')->get();
        $usedSlugs = [];

        foreach ($existingPlans as $plan) {
            $base = Str::slug((string) $plan->name_en) ?: 'plan-'.$plan->id;
            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $usedSlugs, true)) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $usedSlugs[] = $slug;

            DB::table('plans')->where('id', $plan->id)->update(['slug' => $slug]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'landing_eyebrow_en',
                'landing_eyebrow_es',
                'landing_cta_text_en',
                'landing_cta_text_es',
                'landing_hero_image',
                'faqs',
            ]);
        });
    }
};
