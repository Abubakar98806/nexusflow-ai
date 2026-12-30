<?php

namespace App\Enums;

enum ConversationStatus: string
{
    /** Every answer so far was grounded in the knowledge base. */
    case Resolved = 'resolved';

    /** The knowledge base could not answer; a person has to follow up. */
    case Escalated = 'escalated';
}
