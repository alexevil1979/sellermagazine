<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VfLanguage extends Model
{
    protected $fillable = [
        'code',
        'name',
        'native_name',
        'direction',
        'cultural_notes',
        'default_cta',
        'is_primary',
        'is_active',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];
}
