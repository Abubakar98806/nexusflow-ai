<?php

namespace App\Http\Resources;

use App\Models\AiMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One side of an exchange. The answer fields are null on the person's own messages.
 *
 * @mixin AiMessage
 */
class ConversationMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'content' => $this->content,
            'grounded' => $this->isGrounded(),
            'citations' => $this->citations_json ?? [],
            'confidence_score' => $this->confidence_score,
            'latency_ms' => $this->latency_ms,
            'provider' => $this->provider,
            'model' => $this->model,
            'usage' => [
                'prompt_tokens' => $this->prompt_tokens,
                'completion_tokens' => $this->completion_tokens,
                'total_tokens' => $this->prompt_tokens + $this->completion_tokens,
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
