<?php

namespace App\Services\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Repositories\Contracts\LeadRepositoryInterface;
use Illuminate\Support\Str;

/**
 * Brings leads into the current workspace, already scored.
 */
class LeadIntake
{
    public function __construct(
        private LeadRepositoryInterface $leads,
        private LeadScorer $scorer,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function add(array $attributes): Lead
    {
        $lead = $this->scorer->apply(new Lead([
            'status' => LeadStatus::New,
            'deal_value_cents' => 0,
            ...$attributes,
            'last_activity_at' => now(),
        ]));

        $this->leads->save($lead);

        return $lead;
    }

    /**
     * Someone who writes again keeps their lead: only what they sent changes,
     * and the score follows the new message. A missing name or company is taken
     * from the email address.
     *
     * @param  array<string, mixed>  $attributes  Null for what was not sent, except the email address.
     * @return array{lead: Lead, is_new: bool}
     */
    public function addOrUpdate(array $attributes): array
    {
        $email = $attributes['email'];
        $sent = array_filter($attributes, fn (mixed $value): bool => $value !== null);
        $lead = $this->leads->findByEmail($email);

        if ($lead === null) {
            $lead = $this->add(['name' => Str::before($email, '@'), 'company' => Str::after($email, '@'), ...$sent]);

            return ['lead' => $lead, 'is_new' => true];
        }

        $lead->fill([...$sent, 'source' => $lead->source, 'last_activity_at' => now()]);
        $this->leads->save($this->scorer->apply($lead));

        return ['lead' => $lead, 'is_new' => false];
    }
}
