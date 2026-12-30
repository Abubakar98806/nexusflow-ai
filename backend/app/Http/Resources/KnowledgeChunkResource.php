<?php

namespace App\Http\Resources;

use App\Models\KnowledgeChunk;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * chunk_index is the number citations point at.
 *
 * @mixin KnowledgeChunk
 */
class KnowledgeChunkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'chunk_index' => $this->chunk_index,
            'content' => $this->content,
            'token_count' => $this->token_count,
        ];
    }
}
