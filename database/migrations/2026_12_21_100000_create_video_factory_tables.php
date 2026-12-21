<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vf_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->string('name_ru', 120)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vf_genres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vf_category_id')->constrained('vf_categories')->cascadeOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vf_audiences', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->string('age_segment', 40)->nullable();
            $table->text('interests_summary')->nullable();
            $table->text('humor_preferences')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vf_languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 60);
            $table->string('native_name', 60);
            $table->string('direction', 8)->default('ltr');
            $table->text('cultural_notes')->nullable();
            $table->string('default_cta', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vf_characters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('universe', 100)->index();
            $table->string('archetype', 120);
            $table->boolean('is_parody_archetype')->default(false);
            $table->string('age_range', 40)->nullable();
            $table->text('appearance');
            $table->text('hairstyle')->nullable();
            $table->text('wardrobe');
            $table->string('voice_type', 120)->nullable();
            $table->text('mannerisms')->nullable();
            $table->text('personality')->nullable();
            $table->json('typical_emotions')->nullable();
            $table->text('visual_reference_prompt')->nullable();
            $table->string('reference_image_path', 500)->nullable();
            $table->text('rights_clearance_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vf_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 160);
            $table->text('goal')->nullable();
            $table->json('ad_type_target')->nullable();
            $table->string('target_product_line', 120)->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vf_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->foreignId('vf_category_id')->constrained('vf_categories')->restrictOnDelete();
            $table->foreignId('vf_genre_id')->constrained('vf_genres')->restrictOnDelete();
            $table->foreignId('vf_audience_id')->constrained('vf_audiences')->restrictOnDelete();
            $table->foreignId('vf_campaign_id')->nullable()->constrained('vf_campaigns')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_focus', 80)->nullable()->index();

            $table->string('age_segment', 40)->nullable();
            $table->string('geography', 120)->nullable();
            $table->string('language_code', 10)->default('en')->index();
            $table->string('dialogue_language', 10)->default('en');
            $table->json('adaptable_languages')->nullable();

            $table->string('humor_style', 100)->nullable();
            $table->string('emotional_effect', 120)->nullable();
            $table->text('core_idea');
            $table->text('plot_summary');
            $table->string('structure_type', 60)->default('classic_5_beat')->index();
            $table->json('timeline_beats')->nullable();

            $table->text('characters_summary')->nullable();
            $table->text('character_appearance')->nullable();
            $table->text('wardrobe')->nullable();
            $table->text('location');
            $table->text('visual_style');
            $table->text('camera_movement');
            $table->text('lighting');
            $table->text('color_palette');
            $table->json('dialogues')->nullable();
            $table->text('sound_effects')->nullable();
            $table->text('music_mood')->nullable();

            $table->text('hook_opening');
            $table->text('punchline');
            $table->text('final_frame');
            $table->string('cta', 255)->nullable();

            $table->longText('grok_prompt');
            $table->text('negative_prompt')->nullable();
            $table->string('publish_format', 80)->default('YouTube Shorts 9:16 (15s)');

            $table->string('yt_title', 160);
            $table->json('yt_alt_titles')->nullable();
            $table->text('yt_description')->nullable();
            $table->json('yt_hashtags')->nullable();
            $table->json('yt_keywords')->nullable();
            $table->string('yt_pinned_comment', 500)->nullable();
            $table->string('yt_channel_language', 10)->default('en');
            $table->string('yt_category', 80)->default('Entertainment');
            $table->string('series_name', 120)->nullable()->index();

            $table->string('ad_integration_type', 40)->default('viral_entertainment')->index();
            $table->text('ad_integration_details')->nullable();

            $table->string('status', 32)->default('draft')->index();
            $table->unsignedTinyInteger('originality_score')->default(100);
            $table->unsignedTinyInteger('quality_score')->default(0)->index();
            $table->json('quality_breakdown')->nullable();
            $table->decimal('similarity_max_score', 5, 4)->default(0);
            $table->unsignedBigInteger('most_similar_scenario_id')->nullable();
            $table->string('content_fingerprint', 64)->nullable()->index();

            $table->boolean('rights_safety_checked')->default(false);
            $table->json('rights_safety_flags')->nullable();
            $table->boolean('synthetic_disclosure_required')->default(false);

            $table->unsignedSmallInteger('batch_number')->default(1)->index();
            $table->unsignedBigInteger('source_scenario_id')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vf_character_scenario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vf_scenario_id')->constrained('vf_scenarios')->cascadeOnDelete();
            $table->foreignId('vf_character_id')->constrained('vf_characters')->cascadeOnDelete();
            $table->string('role_in_scene', 120)->nullable();
            $table->unique(['vf_scenario_id', 'vf_character_id']);
        });

        Schema::create('vf_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vf_scenario_id')->constrained('vf_scenarios')->cascadeOnDelete();
            $table->foreignId('vf_campaign_id')->nullable()->constrained('vf_campaigns')->nullOnDelete();
            $table->string('channel_name', 120)->default('VaultKey Digital Shorts');
            $table->string('channel_language', 10)->default('en');
            $table->string('platform', 40)->default('youtube_shorts');
            $table->timestamp('scheduled_for')->index();
            $table->timestamp('published_at')->nullable();
            $table->string('status', 32)->default('planned')->index();
            $table->string('youtube_video_id', 64)->nullable();
            $table->string('youtube_url', 255)->nullable();
            $table->string('final_title', 160)->nullable();
            $table->text('final_description')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vf_publication_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vf_publication_id')->constrained('vf_publications')->cascadeOnDelete();
            $table->date('recorded_at')->index();
            $table->unsignedInteger('views')->default(0);
            $table->decimal('avg_view_duration_sec', 6, 2)->default(0);
            $table->decimal('completion_rate_pct', 5, 2)->default(0);
            $table->unsignedInteger('replays')->nullable();
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('comments')->default(0);
            $table->unsignedInteger('subscribers_gained')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('conversions')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vf_publication_metrics');
        Schema::dropIfExists('vf_publications');
        Schema::dropIfExists('vf_character_scenario');
        Schema::dropIfExists('vf_scenarios');
        Schema::dropIfExists('vf_campaigns');
        Schema::dropIfExists('vf_characters');
        Schema::dropIfExists('vf_languages');
        Schema::dropIfExists('vf_audiences');
        Schema::dropIfExists('vf_genres');
        Schema::dropIfExists('vf_categories');
    }
};
