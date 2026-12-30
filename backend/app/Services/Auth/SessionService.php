<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\Contracts\AccessTokenRepositoryInterface;
use App\Support\IssuedSession;
use Carbon\CarbonInterface;

/**
 * Opens the token session shared by sign-in, registration and impersonation.
 */
class SessionService
{
    public function __construct(private AccessTokenRepositoryInterface $tokens) {}

    public function open(User $user, CarbonInterface $expiresAt, ?User $impersonator = null): IssuedSession
    {
        $token = $this->tokens->issue($user, $expiresAt, $impersonator);

        return new IssuedSession($user, $token->plainTextToken, $token->accessToken->getKey(), $expiresAt, $impersonator);
    }
}
