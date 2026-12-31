<?php

namespace App\Services\Workflows;

use App\Services\Workflows\Nodes\AiAnswerNode;
use App\Services\Workflows\Nodes\AiClassifyNode;
use App\Services\Workflows\Nodes\AssignLeadNode;
use App\Services\Workflows\Nodes\ConditionNode;
use App\Services\Workflows\Nodes\CreateLeadNode;
use App\Services\Workflows\Nodes\HttpRequestNode;
use App\Services\Workflows\Nodes\NodeHandler;
use App\Services\Workflows\Nodes\NotifyTeamNode;
use App\Services\Workflows\Nodes\TriggerNode;
use App\Services\Workflows\Nodes\UpdateLeadNode;
use Illuminate\Contracts\Container\Container;

/**
 * The node types a workflow can use. Add a type by adding its handler here.
 */
class NodeRegistry
{
    public const TRIGGER = 'trigger';

    public const HTTP_REQUEST = 'http_request';

    /** @var array<string, class-string<NodeHandler>> */
    private const HANDLERS = [
        self::TRIGGER => TriggerNode::class,
        'condition' => ConditionNode::class,
        'ai_answer' => AiAnswerNode::class,
        'ai_classify' => AiClassifyNode::class,
        'create_lead' => CreateLeadNode::class,
        'update_lead' => UpdateLeadNode::class,
        'assign_lead' => AssignLeadNode::class,
        'notify_team' => NotifyTeamNode::class,
        self::HTTP_REQUEST => HttpRequestNode::class,
    ];

    public function __construct(private Container $container) {}

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys(self::HANDLERS);
    }

    public function has(string $type): bool
    {
        return isset(self::HANDLERS[$type]);
    }

    public function handler(string $type): NodeHandler
    {
        return $this->container->make(self::HANDLERS[$type]);
    }
}
