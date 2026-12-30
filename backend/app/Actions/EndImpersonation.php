<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Revokes the impersonation tokens a super admin opened (one, or all of them)
 * and writes an audit entry for each.
 */
class EndImpersonation
{
    public function handle(User $impersonator, Request $request, ?int $tokenId = null): int
    {
        $tokens = PersonalAccessToken::query()
            ->where('impersonator_id', $impersonator->getKey())
            ->when($tokenId, fn ($query, int $id) => $query->whereKey($id))
            ->with('tokenable')
            ->get();

        foreach ($tokens as $token) {
            $token->delete();

            if ($token->tokenable instanceof User) {
                AuditLog::record('impersonation.stopped', $token->tokenable, $request, impersonator: $impersonator);
            }
        }

        return $tokens->count();
    }
}
