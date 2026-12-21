<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VfGenre extends Model
{
    protected $fillable = [
        'vf_category_id',
        'slug',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(VfCategory::class, 'vf_category_id');
    }

    public function scenarios(): HasMany
    {
        return $this->hasMany(VfScenario::class, 'vf_genre_id');
    }
}
