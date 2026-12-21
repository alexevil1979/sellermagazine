<?php

namespace App\Models;

use App\Enums\VideoPublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VfPublication extends Model
{
    protected $fillable = [
        'vf_scenario_id',
        'vf_campaign_id',
        'channel_name',
        'channel_language',
        'platform',
        'scheduled_for',
        'published_at',
        'status',
        'youtube_video_id',
        'youtube_url',
        'final_title',
        'final_description',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'status' => VideoPublicationStatus::class,
        'scheduled_for' => 'datetime',
        'published_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(VfScenario::class, 'vf_scenario_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(VfCampaign::class, 'vf_campaign_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(VfPublicationMetric::class, 'vf_publication_id');
    }
}
