<?php

namespace App\Enums;

enum TriggerType: string
{
    case Manual = 'manual';
    case LeadCreated = 'lead_created';
    case LeadUpdated = 'lead_updated';
    case ConversationEscalated = 'conversation_escalated';
    case Webhook = 'webhook';
}
