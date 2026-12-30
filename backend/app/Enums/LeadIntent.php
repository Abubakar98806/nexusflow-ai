<?php

namespace App\Enums;

enum LeadIntent: string
{
    case Purchase = 'purchase';
    case Pricing = 'pricing';
    case Integration = 'integration';
    case Support = 'support';
    case Cancellation = 'cancellation';
    case Information = 'information';
}
