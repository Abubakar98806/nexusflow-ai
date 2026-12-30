<?php

namespace Database\Factories;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeDocument;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Document rows only. Use the IndexKnowledgeDocument action for searchable passages.
 *
 * @extends Factory<KnowledgeDocument>
 */
class KnowledgeDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'title' => fake()->sentence(3),
            'category' => 'Policy',
            'status' => KnowledgeStatus::Indexed,
            'token_count' => 100,
        ];
    }
}
