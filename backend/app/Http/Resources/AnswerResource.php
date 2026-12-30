<?php

namespace App\Http\Resources;

use App\Models\AiMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The assistant's answer to the question just asked.
 *
 * @mixin AiMessage
 */
class AnswerResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'conversation_id' => $this->conversation_id,
            'conversation_status' => $this->conversation->status->value,
            'message_id' => $this->id,
            'answer' => $this->content,
            'grounded' => $this->isGrounded(),
            'citations' => $this->citations_json,
            'confidence_score' => $this->confidence_score,
            'latency_ms' => $this->latency_ms,
            'provider' => $this->provider,
            'model' => $this->model,
            'usage' => [
                'prompt_tokens' => $this->prompt_tokens,
                'completion_tokens' => $this->completion_tokens,
                'total_tokens' => $this->prompt_tokens + $this->completion_tokens,
            ],
        ];
    }
}
