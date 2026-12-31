<?php

namespace App\Services\Workflows\Nodes;

use App\Services\Workflows\OutboundUrlGuard;
use App\Services\Workflows\RunContext;
use App\Services\Workflows\StepResult;
use App\Services\Workflows\WorkflowStepException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Calls an external HTTPS endpoint with a JSON body, e.g. a chat webhook.
 */
class HttpRequestNode implements NodeHandler
{
    /** Marks requests made by a workflow, so our own webhooks can refuse them. */
    public const ORIGIN_HEADER = 'X-NexusFlow-Workflow';

    private const MAX_RESPONSE_LENGTH = 2000;

    public function __construct(private OutboundUrlGuard $guard) {}

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2000', 'starts_with:https://'],
            'method' => ['sometimes', Rule::in(['GET', 'POST', 'PUT', 'PATCH'])],
            'body' => ['nullable', 'array'],
        ];
    }

    public function branches(): ?array
    {
        return null;
    }

    public function execute(array $config, RunContext $context): StepResult
    {
        $url = (string) $config['url'];
        $method = $config['method'] ?? 'POST';
        ['host' => $host, 'ip' => $ip] = $this->guard->inspect($url);

        try {
            $response = Http::timeout(config('nexusflow.workflows.http_timeout'))
                ->connectTimeout(4)
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ip}"]]])
                ->withHeaders([self::ORIGIN_HEADER => 'http-request'])
                ->acceptJson()
                ->send($method, $url, $method === 'GET' ? [] : ['json' => $config['body'] ?? $context->payload]);
        } catch (ConnectionException) {
            throw new WorkflowStepException("{$host} did not respond in time.");
        }

        if (! $response->successful()) {
            throw new WorkflowStepException("{$host} answered with HTTP {$response->status()}.");
        }

        return new StepResult([
            'status_code' => $response->status(),
            'response' => $response->json() ?? Str::limit(mb_scrub($response->body()), self::MAX_RESPONSE_LENGTH),
        ]);
    }
}
