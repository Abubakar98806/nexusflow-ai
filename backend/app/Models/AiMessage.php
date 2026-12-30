<?php

namespace App\Models;

use App\Enums\MessageRole;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id', 'conversation_id', 'role', 'content', 'citations_json', 'confidence_score',
    'latency_ms', 'provider', 'model', 'prompt_tokens', 'completion_tokens', 'created_at',
])]
class AiMessage extends Model
{
    use BelongsToWorkspace;

    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MessageRole::class,
            'citations_json' => 'array',
            'confidence_score' => 'float',
            'latency_ms' => 'integer',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
        ];
    }

    /**
     * Whether an answer rests on documents: grounded answers always cite, others never do.
     * Null for the person's own messages.
     */
    public function isGrounded(): ?bool
    {
        return $this->role === MessageRole::Assistant ? filled($this->citations_json) : null;
    }

    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
