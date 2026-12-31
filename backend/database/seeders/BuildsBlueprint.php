<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use Illuminate\Support\Str;

/**
 * Short forms for leads and React Flow elements.
 */
trait BuildsBlueprint
{
    /**
     * @return array<string, mixed>
     */
    private function lead(
        string $name,
        string $company,
        string $jobTitle,
        int $companySize,
        string $source,
        LeadStatus $status,
        int $dealValue,
        string $message,
    ): array {
        return [
            'name' => $name,
            'email' => self::email($name, $company),
            'company' => $company,
            'job_title' => $jobTitle,
            'company_size' => $companySize,
            'source' => $source,
            'status' => $status,
            'deal_value_cents' => $dealValue * 100,
            'message' => $message,
        ];
    }

    private static function email(string $name, string $company): string
    {
        return Str::slug($name, '.').'@'.Str::slug($company).'.example';
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private static function node(string $id, string $type, string $label, int $x, int $y, array $config): array
    {
        return ['id' => $id, 'type' => $type, 'position' => ['x' => $x, 'y' => $y], 'data' => ['label' => $label, 'config' => $config]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function edge(string $source, string $target, ?string $handle = null, ?string $label = null): array
    {
        return array_filter([
            'id' => "{$source}-{$target}",
            'source' => $source,
            'target' => $target,
            'sourceHandle' => $handle,
            'label' => $label,
        ]);
    }
}
