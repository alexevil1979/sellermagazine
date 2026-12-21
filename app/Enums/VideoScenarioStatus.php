<?php

namespace App\Enums;

enum VideoScenarioStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case NeedsRevision = 'needs_revision';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Used = 'used';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In Review',
            self::Approved => 'Approved',
            self::NeedsRevision => 'Needs Revision',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
            self::Used => 'Used',
            self::Archived => 'Archived',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::InReview => 'warning',
            self::Approved => 'success',
            self::NeedsRevision => 'danger',
            self::Scheduled => 'info',
            self::Published => 'primary',
            self::Used => 'success',
            self::Archived => 'gray',
        };
    }
}
