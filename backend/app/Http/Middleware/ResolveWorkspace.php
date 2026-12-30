<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Repositories\Contracts\WorkspaceRepositoryInterface;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the workspace for the request and stores it in the WorkspaceContext.
 *
 * - Members work in their own workspace. The X-Workspace-Slug header, when sent,
 *   must match it, or the request is rejected.
 * - Super admins pick a workspace with the header. Without it they read across
 *   all workspaces; routes using "workspace:required" then answer 422.
 *
 * Must run after authentication and before route model binding (see the
 * middleware priority in bootstrap/app.php) so bound models are scoped.
 */
class ResolveWorkspace
{
    public function __construct(
        private WorkspaceContext $context,
        private WorkspaceRepositoryInterface $workspaces,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $requirement = null): Response
    {
        $this->context->clear();

        /** @var User|null $user */
        $user = $request->user();

        abort_if($user === null, Response::HTTP_UNAUTHORIZED, 'Unauthenticated.');

        $header = config('nexusflow.workspace_header');
        $slug = $request->header($header);

        if ($user->isSuperAdmin()) {
            if (filled($slug)) {
                $workspace = $this->workspaces->findBySlug($slug);
                abort_if($workspace === null, Response::HTTP_NOT_FOUND, 'Workspace not found.');
                $this->context->set($workspace);
            } else {
                abort_if($requirement === 'required', Response::HTTP_UNPROCESSABLE_ENTITY, "Choose a workspace with the {$header} header.");
                $this->context->bypass();
            }

            return $next($request);
        }

        $workspace = $user->workspace;

        abort_if($workspace === null, Response::HTTP_FORBIDDEN, 'This account is not attached to a workspace.');
        abort_if(
            filled($slug) && $slug !== $workspace->slug,
            Response::HTTP_FORBIDDEN,
            'You do not have access to this workspace.',
        );
        abort_unless($workspace->status->allowsAccess(), Response::HTTP_PAYMENT_REQUIRED, 'This workspace is suspended.');

        $this->context->set($workspace);

        return $next($request);
    }

    /**
     * Reset the context once the response has been sent.
     */
    public function terminate(Request $request, Response $response): void
    {
        $this->context->clear();
    }
}
