<?php

namespace App\Models;

use App\Enums\VideoAdType;
use App\Enums\VideoScenarioStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VfScenario extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'vf_category_id',
        'vf_genre_id',
        'vf_audience_id',
        'vf_campaign_id',
        'product_id',
        'product_focus',
        'age_segment',
        'geography',
        'language_code',
        'dialogue_language',
        'adaptable_languages',
        'humor_style',
        'emotional_effect',
        'core_idea',
        'plot_summary',
        'structure_type',
        'timeline_beats',
        'characters_summary',
        'character_appearance',
        'wardrobe',
        'location',
        'visual_style',
        'camera_movement',
        'lighting',
        'color_palette',
        'dialogues',
        'sound_effects',
        'music_mood',
        'hook_opening',
        'punchline',
        'final_frame',
        'cta',
        'grok_prompt',
        'negative_prompt',
        'publish_format',
        'yt_title',
        'yt_alt_titles',
        'yt_description',
        'yt_hashtags',
        'yt_keywords',
        'yt_pinned_comment',
        'yt_channel_language',
        'yt_category',
        'series_name',
        'ad_integration_type',
        'ad_integration_details',
        'status',
        'originality_score',
        'quality_score',
        'quality_breakdown',
        'similarity_max_score',
        'most_similar_scenario_id',
        'content_fingerprint',
        'rights_safety_checked',
        'rights_safety_flags',
        'synthetic_disclosure_required',
        'batch_number',
        'source_scenario_id',
        'used_at',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    protected $casts = [
        'adaptable_languages' => 'array',
        'timeline_beats' => 'array',
        'dialogues' => 'array',
        'yt_alt_titles' => 'array',
        'yt_hashtags' => 'array',
        'yt_keywords' => 'array',
        'quality_breakdown' => 'array',
        'rights_safety_flags' => 'array',
        'ad_integration_type' => VideoAdType::class,
        'status' => VideoScenarioStatus::class,
        'originality_score' => 'integer',
        'quality_score' => 'integer',
        'similarity_max_score' => 'float',
        'rights_safety_checked' => 'boolean',
        'synthetic_disclosure_required' => 'boolean',
        'batch_number' => 'integer',
        'used_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(VfCategory::class, 'vf_category_id');
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(VfGenre::class, 'vf_genre_id');
    }

    public function audience(): BelongsTo
    {
        return $this->belongsTo(VfAudience::class, 'vf_audience_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VfCampaign::class, 'vf_campaign_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(VfCharacter::class, 'vf_character_scenario', 'vf_scenario_id', 'vf_character_id')
            ->withPivot('role_in_scene');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(VfPublication::class, 'vf_scenario_id');
    }

    public function mostSimilarScenario(): BelongsTo
    {
        return $this->belongsTo(self::class, 'most_similar_scenario_id');
    }

    public function sourceScenario(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_scenario_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', VideoScenarioStatus::Approved->value);
    }

    public function scopeHighQuality(Builder $query, ?int $minScore = null): Builder
    {
        return $query->where('quality_score', '>=', $minScore ?? (int) config('video_factory.min_approval_score', 75));
    }

    public function canBeApproved(): bool
    {
        $minScore = (int) config('video_factory.min_approval_score', 75);
        $maxSim = (float) config('video_factory.max_similarity_threshold', 0.45);
        $flags = $this->rights_safety_flags ?? [];

        return $this->quality_score >= $minScore
            && (float) $this->similarity_max_score < $maxSim
            && count($flags) === 0;
    }

    public function youtubePackText(): string
    {
        $hashtags = implode(' ', $this->yt_hashtags ?? []);
        $altTitles = implode("\n- ", $this->yt_alt_titles ?? []);

        return trim(
            "TITLE:\n{$this->yt_title}\n\n"
            . ($altTitles !== '' ? "ALT TITLES:\n- {$altTitles}\n\n" : '')
            . "DESCRIPTION:\n{$this->yt_description}\n\n"
            . "HASHTAGS:\n{$hashtags}\n\n"
            . "PINNED COMMENT:\n{$this->yt_pinned_comment}\n\n"
            . "CTA:\n{$this->cta}\n\n"
            . "CHANNEL LANGUAGE: {$this->yt_channel_language} | CATEGORY: {$this->yt_category}"
            . ($this->series_name ? " | SERIES: {$this->series_name}" : '')
        );
    }
}
