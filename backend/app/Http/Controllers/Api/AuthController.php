<?php

namespace App\Http\Controllers\Api;

use App\Actions\EndImpersonation;
use App\Actions\RegisterWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuthSession;
use App\Support\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const TOKEN_TTL_HOURS = 12;

    /** Compared when the email is unknown, so both failures take equally long. */
    private const UNKNOWN_USER_HASH = '$2y$12$NCW0cXX/0CgOs3o/x7pa8uEIAerq//FSqgYMYdkJS9CMgQ8yZqZSS';

    public function __construct(private AuthSession $session) {}

    /**
     * Email and password sign-in for every role. Returns a bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->with('workspace')->first();

        if (! Hash::check($request->validated('password'), $user?->password ?? self::UNKNOWN_USER_HASH) || $user === null) {
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        abort_if(
            $user->workspace !== null && ! $user->workspace->status->allowsAccess(),
            Response::HTTP_PAYMENT_REQUIRED,
            'This workspace is suspended.',
        );

        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('user.signed_in', $user, $request);

        return response()->json($this->session->issue($user, now()->addHours(self::TOKEN_TTL_HOURS)));
    }

    /**
     * Self-serve onboarding: creates the workspace and signs its owner in.
     */
    public function register(RegisterRequest $request, RegisterWorkspace $registerWorkspace): JsonResponse
    {
        $user = $registerWorkspace->handle($request->validated());

        AuditLog::record('workspace.registered', $user, $request);

        // Reload so the response carries every column, not just the ones that were set.
        $user = User::query()->with('workspace')->findOrFail($user->getKey());

        return response()->json(
            $this->session->issue($user, now()->addHours(self::TOKEN_TTL_HOURS)),
            Response::HTTP_CREATED,
        );
    }

    /**
     * The signed-in user and the workspace they are working in.
     */
    public function me(Request $request, WorkspaceContext $context): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $context->workspace();
        $impersonatorId = $user->impersonatorId();
        $impersonator = $impersonatorId ? User::query()->find($impersonatorId) : null;

        return response()->json([
            'user' => new UserResource($user),
            'workspace' => $workspace ? new WorkspaceResource($workspace) : null,
            'impersonation' => $impersonator
                ? $this->session->impersonation($impersonator, $user->currentAccessToken()->getKey())
                : null,
        ]);
    }

    /**
     * Revokes the current token. A super admin's open impersonations end with it.
     */
    public function logout(Request $request, EndImpersonation $endImpersonation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        AuditLog::record($user->impersonatorId() ? 'impersonation.stopped' : 'user.signed_out', $user, $request);

        if ($user->isSuperAdmin()) {
            $endImpersonation->handle($user, $request);
        }

        $user->currentAccessToken()->delete();

        return response()->json(['status' => 'signed_out']);
    }
}
