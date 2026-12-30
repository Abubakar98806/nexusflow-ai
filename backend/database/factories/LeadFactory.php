<?php

namespace Database\Factories;

use App\Enums\LeadIntent;
use App\Enums\LeadSentiment;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'company' => fake()->company(),
            'source' => 'website',
            'status' => LeadStatus::New,
            'score' => 50,
            'sentiment' => LeadSentiment::Neutral,
            'intent' => LeadIntent::Information,
            'deal_value_cents' => 500_000,
            'message' => 'Could you send some general information?',
        ];
    }
}
