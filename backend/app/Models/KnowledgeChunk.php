<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One searchable passage. keywords_json maps stemmed terms to their frequency.
 */
#[Fillable(['workspace_id', 'document_id', 'chunk_index', 'content', 'keywords_json', 'term_count', 'token_count'])]
class KnowledgeChunk extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chunk_index' => 'integer',
            'keywords_json' => 'array',
            'term_count' => 'integer',
            'token_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<KnowledgeDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(KnowledgeDocument::class, 'document_id');
    }
}
