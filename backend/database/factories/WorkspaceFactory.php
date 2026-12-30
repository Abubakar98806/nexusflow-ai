<?php

namespace Database\Factories;

use App\Enums\WorkspacePlan;
use App\Enums\WorkspaceStatus;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99_999),
            'plan' => WorkspacePlan::Pro,
            'status' => WorkspaceStatus::Active,
            'mrr_cents' => 29_900,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => WorkspaceStatus::Suspended]);
    }
}
