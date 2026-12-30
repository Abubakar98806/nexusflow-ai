<?php

namespace App\Http\Resources;

use App\Models\KnowledgeDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KnowledgeDocument
 */
class KnowledgeDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'title' => $this->title,
            'category' => $this->category,
            'status' => $this->status->value,
            'token_count' => $this->token_count,
            'chunk_count' => $this->whenCounted('chunks'),
            'chunks' => KnowledgeChunkResource::collection($this->whenLoaded('chunks')),
            'created_by' => $this->whenLoaded('author', fn () => $this->author?->only(['id', 'name'])),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
