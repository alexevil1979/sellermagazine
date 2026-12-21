<?php

namespace App\Policies;

class VideoFactoryPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'video_factory';
    }
}
