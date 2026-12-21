<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VfPublicationMetric extends Model
{
    protected $fillable = [
        'vf_publication_id',
        'recorded_at',
        'views',
        'avg_view_duration_sec',
        'completion_rate_pct',
        'replays',
        'likes',
        'comments',
        'subscribers_gained',
        'clicks',
        'conversions',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'date',
        'views' => 'integer',
        'avg_view_duration_sec' => 'float',
        'completion_rate_pct' => 'float',
        'replays' => 'integer',
        'likes' => 'integer',
        'comments' => 'integer',
        'subscribers_gained' => 'integer',
        'clicks' => 'integer',
        'conversions' => 'integer',
    ];

    public function publication(): BelongsTo
    {
        return $this->belongsTo(VfPublication::class, 'vf_publication_id');
    }
}
