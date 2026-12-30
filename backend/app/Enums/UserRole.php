<?php

namespace App\Enums;

enum UserRole: string
{
    /** Platform owner. Not attached to a workspace. */
    case SuperAdmin = 'super_admin';

    /** Workspace owner. */
    case Admin = 'admin';

    /** Support or sales operator. */
    case Agent = 'agent';

    /** Read-only analyst. */
    case Viewer = 'viewer';
}
