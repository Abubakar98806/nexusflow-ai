<?php

namespace App\Enums;

enum WorkspaceStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case Suspended = 'suspended';

    public function allowsAccess(): bool
    {
        return $this !== self::Suspended;
    }
}
