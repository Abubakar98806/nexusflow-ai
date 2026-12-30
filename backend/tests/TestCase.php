<?php

namespace Tests;

use App\Actions\IndexKnowledgeDocument;
use App\Enums\UserRole;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Signs in with a real bearer token, as clients do.
     */
    protected function signIn(User $user): static
    {
        // The guard caches the user of the previous request.
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('web')->plainTextToken);
    }

    protected function member(Workspace $workspace, UserRole $role = UserRole::Admin): User
    {
        return User::factory()->for($workspace)->role($role)->create();
    }

    protected function indexDocument(Workspace $workspace, string $title, string $content): KnowledgeDocument
    {
        return app(WorkspaceContext::class)->runAs(
            $workspace,
            fn (): KnowledgeDocument => app(IndexKnowledgeDocument::class)->handle($title, 'Policy', $content),
        );
    }
}
