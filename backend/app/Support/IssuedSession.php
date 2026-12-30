<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * A new bearer token and whose it is. The plain token is only known at this
 * moment; the database keeps a hash of it.
 */
final readonly class IssuedSession
{
    public function __construct(
        public User $user,
        public string $token,
        public int $tokenId,
        public CarbonInterface $expiresAt,
        public ?User $impersonator = null,
    ) {}
}
