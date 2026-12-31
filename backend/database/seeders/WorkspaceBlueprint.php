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
     * @return list<array{title: string, category: string, file: string, author: string}>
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
     * What other systems sent to the workflows with a webhook, per workflow name.
     * Runs of the other workflows follow from the leads and conversations.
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
