<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\Contracts\AccessTokenRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Audit\AuditService;
use App\Services\Workspaces\WorkspaceService;
use App\Support\IssuedSession;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Signs people in and out, with every step in the audit log.
 */
class AuthService
{
    private const TOKEN_TTL_HOURS = 12;

    /** Compared when the email is unknown, so both failures take equally long. */
    private const UNKNOWN_USER_HASH = '$2y$12$NCW0cXX/0CgOs3o/x7pa8uEIAerq//FSqgYMYdkJS9CMgQ8yZqZSS';

    public function __construct(
        private UserRepositoryInterface $users,
        private AccessTokenRepositoryInterface $tokens,
        private WorkspaceService $workspaces,
        private ImpersonationService $impersonations,
        private SessionService $sessions,
        private AuditService $audit,
    ) {}

    /**
     * @throws ValidationException
     */
    public function login(string $email, string $password): IssuedSession
    {
        $user = $this->users->findByEmail($email);

        if (! Hash::check($password, $user?->password ?? self::UNKNOWN_USER_HASH) || $user === null) {
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        abort_if(
            $user->workspace !== null && ! $user->workspace->status->allowsAccess(),
            Response::HTTP_PAYMENT_REQUIRED,
            'This workspace is suspended.',
        );

        $this->users->touchLastLogin($user);
        $this->audit->record('user.signed_in', $user);

        return $this->openSession($user);
    }

    /**
     * Creates the workspace and signs its owner in.
     *
     * @param  array{workspace_name: string, name: string, email: string, password: string, industry?: string|null, timezone?: string|null}  $data
     */
    public function register(array $data): IssuedSession
    {
        $owner = $this->workspaces->register($data);

        $this->audit->record('workspace.registered', $owner);

        // Reload so the response carries every column, not just the ones that were set.
        return $this->openSession($this->users->findWithWorkspace($owner->getKey()));
    }

    /**
     * The super admin behind the user's current token, if any.
     */
    public function impersonatorOf(User $user): ?User
    {
        $impersonatorId = $user->impersonatorId();

        return $impersonatorId ? $this->users->find($impersonatorId) : null;
    }

    /**
     * Revokes the current token. A super admin's open impersonations end with it.
     */
    public function logout(User $user): void
    {
        $this->audit->record($user->impersonatorId() ? 'impersonation.stopped' : 'user.signed_out', $user);

        if ($user->isSuperAdmin()) {
            $this->impersonations->stop($user);
        }

        $this->tokens->delete($user->currentAccessToken());
    }

    private function openSession(User $user): IssuedSession
    {
        return $this->sessions->open($user, now()->addHours(self::TOKEN_TTL_HOURS));
    }
}
