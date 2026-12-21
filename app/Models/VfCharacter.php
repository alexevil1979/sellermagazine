<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class VfCharacter extends Model
{
    protected $fillable = [
        'code',
        'name',
        'universe',
        'archetype',
        'is_parody_archetype',
        'age_range',
        'appearance',
        'hairstyle',
        'wardrobe',
        'voice_type',
        'mannerisms',
        'personality',
        'typical_emotions',
        'visual_reference_prompt',
        'reference_image_path',
        'rights_clearance_note',
        'is_active',
    ];

    protected $casts = [
        'is_parody_archetype' => 'boolean',
        'typical_emotions' => 'array',
        'is_active' => 'boolean',
    ];

    public function scenarios(): BelongsToMany
    {
        return $this->belongsToMany(VfScenario::class, 'vf_character_scenario', 'vf_character_id', 'vf_scenario_id')
            ->withPivot('role_in_scene');
    }
}
