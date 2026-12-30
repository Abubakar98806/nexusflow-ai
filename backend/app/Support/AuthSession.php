<?php

namespace App\Support;

use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Issues Sanctum tokens and builds the session payload shared by sign-in,
 * registration and impersonation.
 */
class AuthSession
{
    public const TOKEN_WEB = 'web';

    public const TOKEN_IMPERSONATION = 'impersonation';

    /**
     * @return array<string, mixed>
     */
    public function issue(User $user, CarbonInterface $expiresAt, ?User $impersonator = null): array
    {
        $token = $user->createToken(
            $impersonator ? self::TOKEN_IMPERSONATION : self::TOKEN_WEB,
            [$user->role->value],
            $expiresAt,
        );

        if ($impersonator) {
            $token->accessToken->forceFill(['impersonator_id' => $impersonator->getKey()])->save();
        }

        $workspace = $user->workspace;

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => new UserResource($user),
            'workspace' => $workspace ? new WorkspaceResource($workspace) : null,
            'impersonation' => $impersonator ? $this->impersonation($impersonator, $token->accessToken->getKey()) : null,
        ];
    }

    /**
     * @return array{id: int, impersonator: array{id: int, name: string, email: string}}
     */
    public function impersonation(User $impersonator, int $tokenId): array
    {
        return [
            'id' => $tokenId,
            'impersonator' => $impersonator->only(['id', 'name', 'email']),
        ];
    }
}
