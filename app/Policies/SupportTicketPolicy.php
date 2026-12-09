<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

/**
 * Tickets are private to their author and the administration (BR-060).
 */
class SupportTicketPolicy
{
    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->isAdmin() || $user->getKey() === $ticket->user_id;
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
