<?php

namespace Database\Seeders;

/**
 * Content of one seeded workspace.
 */
interface WorkspaceBlueprint
{
    /**
     * @return array<string, mixed>
     */
    public function workspace(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function users(): array;

    /**
     * @return list<array{title: string, category: string, file: string}>
     */
    public function documents(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function leads(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function workflows(): array;

    /**
     * Trigger payloads for past runs, per workflow name.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function runPayloads(): array;

    /**
     * Questions for past conversations.
     *
     * @return list<string>
     */
    public function questions(): array;
}
