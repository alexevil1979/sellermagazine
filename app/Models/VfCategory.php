<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VfCategory extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'name',
        'name_ru',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function genres(): HasMany
    {
        return $this->hasMany(VfGenre::class, 'vf_category_id');
    }

    public function scenarios(): HasMany
    {
        return $this->hasMany(VfScenario::class, 'vf_category_id');
    }
}
