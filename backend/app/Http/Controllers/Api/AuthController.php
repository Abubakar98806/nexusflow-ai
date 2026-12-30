<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\SessionResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Support\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    /**
     * Email and password sign-in for every role. Returns a bearer token.
     */
    public function login(LoginRequest $request): SessionResource
    {
        return SessionResource::make($this->auth->login($request->validated('email'), $request->validated('password')));
    }

    /**
     * Self-serve onboarding: creates the workspace and signs its owner in.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        return SessionResource::make($this->auth->register($request->validated()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * The signed-in user and the workspace they are working in.
     */
    public function me(Request $request, WorkspaceContext $context): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $context->workspace();
        $impersonator = $this->auth->impersonatorOf($user);

        return response()->json([
            'user' => new UserResource($user),
            'workspace' => $workspace ? new WorkspaceResource($workspace) : null,
            'impersonation' => $impersonator
                ? SessionResource::impersonation($impersonator, $user->currentAccessToken()->getKey())
                : null,
        ]);
    }

    /**
     * Revokes the current token. A super admin's open impersonations end with it.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return response()->json(['status' => 'signed_out']);
    }
}
