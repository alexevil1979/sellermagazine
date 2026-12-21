<?php

namespace App\Enums;

enum VideoAdType: string
{
    case ViralEntertainment = 'viral_entertainment';
    case SoftIntegration = 'soft_integration';
    case DirectPromotion = 'direct_promotion';

    public function label(): string
    {
        return match ($this) {
            self::ViralEntertainment => 'Type A — Viral Entertainment',
            self::SoftIntegration => 'Type B — Soft Brand Integration',
            self::DirectPromotion => 'Type C — Direct Promotion',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::ViralEntertainment => 'Viral (A)',
            self::SoftIntegration => 'Soft (B)',
            self::DirectPromotion => 'Direct (C)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ViralEntertainment => 'info',
            self::SoftIntegration => 'warning',
            self::DirectPromotion => 'primary',
        };
    }
}
