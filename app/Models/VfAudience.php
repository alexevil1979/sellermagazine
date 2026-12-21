<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VfAudience extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'age_segment',
        'interests_summary',
        'humor_preferences',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scenarios(): HasMany
    {
        return $this->hasMany(VfScenario::class, 'vf_audience_id');
    }
}
