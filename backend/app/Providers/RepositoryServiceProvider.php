<?php

namespace App\Providers;

use App\Repositories\Contracts\AccessTokenRepositoryInterface;
use App\Repositories\Contracts\AiConversationRepositoryInterface;
use App\Repositories\Contracts\AiMessageRepositoryInterface;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Repositories\Contracts\KnowledgeChunkRepositoryInterface;
use App\Repositories\Contracts\KnowledgeDocumentRepositoryInterface;
use App\Repositories\Contracts\LeadRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use App\Repositories\Contracts\WorkflowRunRepositoryInterface;
use App\Repositories\Contracts\WorkspaceRepositoryInterface;
use App\Repositories\Eloquent\AccessTokenRepository;
use App\Repositories\Eloquent\AiConversationRepository;
use App\Repositories\Eloquent\AiMessageRepository;
use App\Repositories\Eloquent\AuditLogRepository;
use App\Repositories\Eloquent\KnowledgeChunkRepository;
use App\Repositories\Eloquent\KnowledgeDocumentRepository;
use App\Repositories\Eloquent\LeadRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Repositories\Eloquent\WorkflowRepository;
use App\Repositories\Eloquent\WorkflowRunRepository;
use App\Repositories\Eloquent\WorkspaceRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Ties each repository interface to the class that implements it.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        AccessTokenRepositoryInterface::class => AccessTokenRepository::class,
        AiConversationRepositoryInterface::class => AiConversationRepository::class,
        AiMessageRepositoryInterface::class => AiMessageRepository::class,
        AuditLogRepositoryInterface::class => AuditLogRepository::class,
        KnowledgeChunkRepositoryInterface::class => KnowledgeChunkRepository::class,
        KnowledgeDocumentRepositoryInterface::class => KnowledgeDocumentRepository::class,
        LeadRepositoryInterface::class => LeadRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
        WorkflowRepositoryInterface::class => WorkflowRepository::class,
        WorkflowRunRepositoryInterface::class => WorkflowRunRepository::class,
        WorkspaceRepositoryInterface::class => WorkspaceRepository::class,
    ];
}
