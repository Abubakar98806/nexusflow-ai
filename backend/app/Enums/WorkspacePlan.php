<?php

namespace App\Enums;

enum WorkspacePlan: string
{
    case Starter = 'starter';
    case Pro = 'pro';
    case Enterprise = 'enterprise';

    /** List price per month, in cents. Contracts may differ (workspaces.mrr_cents). */
    public function listPriceCents(): int
    {
        return match ($this) {
            self::Starter => 4_900,
            self::Pro => 29_900,
            self::Enterprise => 149_900,
        };
    }
}
