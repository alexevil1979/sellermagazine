<?php

namespace App\Policies;

class SupportTicketPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'support_tickets';
    }
}
