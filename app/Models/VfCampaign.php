<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VfCampaign extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'goal',
        'ad_type_target',
        'target_product_line',
        'starts_at',
        'ends_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'ad_type_target' => 'array',
        'starts_at' => 'date',
        'ends_at' => 'date',
    ];

    public function scenarios(): HasMany
    {
        return $this->hasMany(VfScenario::class, 'vf_campaign_id');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(VfPublication::class, 'vf_campaign_id');
    }
}
