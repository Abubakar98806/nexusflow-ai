<?php

namespace App\Http\Controllers\Api;

use App\Actions\EndImpersonation;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImpersonateRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuthSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Super admins only (role:super_admin). An impersonation token belongs to the
 * impersonated user, so it carries that user's rights and nothing more: it can
 * never reach these routes or open another impersonation.
 */
class ImpersonationController extends Controller
{
    private const TOKEN_TTL_MINUTES = 60;

    public function store(ImpersonateRequest $request, AuthSession $session): JsonResponse
    {
        $target = $this->findTarget($request->validated());

        abort_unless($target->workspace->status->allowsAccess(), Response::HTTP_PAYMENT_REQUIRED, 'This workspace is suspended.');

        /** @var User $admin */
        $admin = $request->user();
        $payload = $session->issue($target, now()->addMinutes(self::TOKEN_TTL_MINUTES), $admin);

        AuditLog::record('impersonation.started', $target, $request, ['role' => $target->role->value], $admin);

        return response()->json($payload);
    }

    /**
     * Called with the super admin's own token. Ends one impersonation
     * (impersonation_id) or every one this admin has open.
     */
    public function destroy(Request $request, EndImpersonation $endImpersonation): JsonResponse
    {
        $validated = $request->validate(['impersonation_id' => ['nullable', 'integer']]);

        return response()->json([
            'status' => 'stopped',
            'ended' => $endImpersonation->handle($request->user(), $request, $validated['impersonation_id'] ?? null),
        ]);
    }

    /**
     * @param  array{user_id?: int, workspace_slug?: string, role?: string}  $data
     *
     * @throws ValidationException
     */
    private function findTarget(array $data): User
    {
        $byId = isset($data['user_id']);

        $target = User::query()
            ->when($byId, fn ($query) => $query->whereKey($data['user_id']))
            ->when(! $byId, fn ($query) => $query
                ->where('role', $data['role'] ?? UserRole::Admin->value)
                ->whereRelation('workspace', 'slug', $data['workspace_slug']))
            ->where('role', '!=', UserRole::SuperAdmin)
            ->whereNotNull('workspace_id')
            ->with('workspace')
            ->orderBy('id')
            ->first();

        return $target ?? throw ValidationException::withMessages([
            $byId ? 'user_id' : 'workspace_slug' => 'No workspace member matches this request.',
        ]);
    }
}
