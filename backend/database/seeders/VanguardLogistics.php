<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Enums\WorkspaceStatus;
use App\Models\Lead;

class VanguardLogistics implements WorkspaceBlueprint
{
    use BuildsBlueprint;

    public function workspace(): array
    {
        return [
            'name' => 'Vanguard Logistics',
            'slug' => 'vanguard-logistics',
            'industry' => 'Freight and Logistics',
            'plan' => WorkspacePlan::Pro,
            'status' => WorkspaceStatus::Active,
            'mrr_cents' => 129_900,
            'timezone' => 'America/Chicago',
        ];
    }

    public function users(): array
    {
        return [
            ['name' => 'Marcus Reyes', 'email' => 'marcus.reyes@vanguard-logistics.example', 'role' => UserRole::Admin, 'job_title' => 'Director of Customer Operations'],
            ['name' => 'Priya Nair', 'email' => 'priya.nair@vanguard-logistics.example', 'role' => UserRole::Agent, 'job_title' => 'Senior Account Coordinator'],
            ['name' => 'Tom Lindqvist', 'email' => 'tom.lindqvist@vanguard-logistics.example', 'role' => UserRole::Agent, 'job_title' => 'Sales Executive'],
            ['name' => 'Elena Petrova', 'email' => 'elena.petrova@vanguard-logistics.example', 'role' => UserRole::Viewer, 'job_title' => 'Business Analyst'],
        ];
    }

    public function documents(): array
    {
        return [
            ['title' => 'Freight Service Level Agreement', 'category' => 'SLA', 'file' => 'vanguard-sla.md'],
            ['title' => 'Refund and Cargo Claims Policy', 'category' => 'Policy', 'file' => 'vanguard-refunds.md'],
            ['title' => 'Shipper Onboarding SOP', 'category' => 'Onboarding', 'file' => 'vanguard-onboarding.md'],
        ];
    }

    public function leads(): array
    {
        return [
            $this->lead('Dana Whitfield', 'Northwind Appliances', 'VP Supply Chain', 1800, 'referral', LeadStatus::Qualified, 240_000, 'We are ready to move forward with two regional lanes and would like to sign the contract this quarter. The proposal looked great.'),
            $this->lead('Omar Haddad', 'Crescent Foods', 'Director of Logistics', 640, 'website', LeadStatus::Proposal, 185_000, 'Could you send a quote for temperature controlled freight, about 40 pallets a week? We have budget approved for this quarter.'),
            $this->lead('Sofia Lindgren', 'Nordhaus Furniture', 'Logistics Manager', 320, 'trade_show', LeadStatus::Contacted, 72_000, 'It was good to meet your team at the trade fair. What are your rates for palletised road freight from Chicago to Denver?'),
            $this->lead('Kevin Osei', 'Brightline Medical Supply', 'Head of Procurement', 450, 'website', LeadStatus::New, 156_000, 'We need a carrier for medical devices and want to get started this month. Please send a proposal with cold chain options.'),
            $this->lead('Rachel Kim', 'Pacific Outdoor Gear', 'Operations Lead', 140, 'email_campaign', LeadStatus::Contacted, 38_000, 'Does your booking API integrate with NetSuite? We would like shipments to be created from our sales orders.'),
            $this->lead('Luis Ortega', 'Ortega Tile and Stone', 'Owner', 28, 'website', LeadStatus::New, 9_500, 'What does it cost to ship heavy pallets twice a month within Texas?'),
            $this->lead('Hannah Vogel', 'Vogel Automotive Parts', 'Chief Operating Officer', 2300, 'partner', LeadStatus::Proposal, 410_000, 'Impressed by your on-time numbers. Procurement is ready to go ahead with the rollout, so please confirm a start date.'),
            $this->lead('Ben Carver', 'Carver and Sons Brewing', 'Warehouse Lead', 60, 'website', LeadStatus::Contacted, 14_000, 'Our last two deliveries were late and nobody called us. This is a real problem for our stores.'),
            $this->lead('Aisha Rahman', 'Lumen Lighting', 'Supply Chain Analyst', 210, 'linkedin', LeadStatus::New, 27_000, 'I am comparing carriers for a report. Could you share an overview of your service areas?'),
            $this->lead('Peter Novak', 'Novak Industrial', 'Director of Operations', 980, 'referral', LeadStatus::Won, 220_000, 'Thanks for the smooth kickoff. We are happy to sign the annual contract.'),
            $this->lead('Grace Miller', 'Harvest Lane Organics', 'Founder', 45, 'email_campaign', LeadStatus::Lost, 11_000, 'Your rates are too expensive for our volume, so we want to cancel the application.'),
            $this->lead('Yuki Tanaka', 'Tanaka Precision Tools', 'IT Manager', 370, 'website', LeadStatus::Qualified, 64_000, 'We run SAP and need webhook updates for every scan. Can your API connect to our ERP?'),
            $this->lead('Colin Burke', 'Burke Event Rentals', 'Coordinator', 18, 'website', LeadStatus::New, 6_000, 'Do you handle one-off moves for events on weekends?'),
        ];
    }

    public function workflows(): array
    {
        return [
            [
                'name' => 'High-Intent Lead Routing',
                'description' => 'Sends strong leads to the agent with the fewest open leads and keeps the rest in nurturing.',
                'trigger_type' => TriggerType::LeadCreated,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'New lead arrives', 0, 160, ['required_fields' => ['lead_id']]),
                    self::node('classify', 'ai_classify', 'Read sentiment and intent', 260, 160, ['text' => '{{lead.message}}']),
                    self::node('is-hot', 'condition', 'Score is 70 or higher', 520, 160, ['field' => '{{lead.score}}', 'operator' => 'greater_or_equal', 'value' => 70]),
                    self::node('assign', 'assign_lead', 'Assign to available agent', 780, 60, []),
                    self::node('qualify', 'update_lead', 'Mark as qualified', 1040, 60, ['status' => 'qualified', 'note' => 'Routed automatically. Intent: {{nodes.classify.intent}}, sentiment: {{nodes.classify.sentiment}}.']),
                    self::node('notify', 'notify_team', 'Notify the agent', 1300, 60, [
                        'recipients' => 'assigned_agent',
                        'subject' => 'New high-intent lead: {{lead.company}}',
                        'message' => "{{lead.name}} from {{lead.company}} scored {{lead.score}}.\n\nMessage: {{lead.message}}",
                    ]),
                    self::node('nurture', 'update_lead', 'Keep in nurturing', 780, 280, ['note' => 'Score {{lead.score}} is below the routing threshold. Added to nurturing.']),
                ],
                'edges_json' => [
                    self::edge('trigger', 'classify'),
                    self::edge('classify', 'is-hot'),
                    self::edge('is-hot', 'assign', 'true', 'Yes'),
                    self::edge('assign', 'qualify'),
                    self::edge('qualify', 'notify'),
                    self::edge('is-hot', 'nurture', 'false', 'No'),
                ],
            ],
            [
                'name' => 'Delayed Shipment Response',
                'description' => 'Looks up the right policy for a shipment complaint and hands the team a cited reply.',
                'trigger_type' => TriggerType::Webhook,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'Shipment complaint received', 0, 160, ['required_fields' => ['customer', 'shipment_reference', 'message']]),
                    self::node('classify', 'ai_classify', 'Read sentiment', 260, 160, ['text' => '{{trigger.message}}']),
                    self::node('answer', 'ai_answer', 'Find the policy', 520, 160, ['question' => '{{trigger.message}}']),
                    self::node('is-covered', 'condition', 'Covered by a policy', 780, 160, ['field' => '{{nodes.answer.grounded}}', 'operator' => 'equals', 'value' => true]),
                    self::node('notify-agents', 'notify_team', 'Send reply to agents', 1040, 60, [
                        'recipients' => 'agents',
                        'subject' => 'Suggested reply for {{trigger.customer}} ({{trigger.shipment_reference}})',
                        'message' => "Sentiment: {{nodes.classify.sentiment}}\n\n{{nodes.answer.answer}}",
                    ]),
                    self::node('notify-admins', 'notify_team', 'Escalate to management', 1040, 280, [
                        'recipients' => 'admins',
                        'subject' => 'No policy found for {{trigger.customer}} ({{trigger.shipment_reference}})',
                        'message' => '{{trigger.message}}',
                    ]),
                ],
                'edges_json' => [
                    self::edge('trigger', 'classify'),
                    self::edge('classify', 'answer'),
                    self::edge('answer', 'is-covered'),
                    self::edge('is-covered', 'notify-agents', 'true', 'Yes'),
                    self::edge('is-covered', 'notify-admins', 'false', 'No'),
                ],
            ],
        ];
    }

    public function runPayloads(): array
    {
        $leads = Lead::query()->orderBy('id')->limit(6)->pluck('id')->map(fn (int $id): array => ['lead_id' => $id])->all();

        return [
            // The last lead was removed before its run started, so that run fails.
            'High-Intent Lead Routing' => [...$leads, ['lead_id' => 0]],
            'Delayed Shipment Response' => [
                ['customer' => 'Carver and Sons Brewing', 'shipment_reference' => 'VL-482913', 'message' => 'Our Priority Express shipment arrived 6 hours late. What credit do we receive?'],
                ['customer' => 'Crescent Foods', 'shipment_reference' => 'VL-483377', 'message' => 'Two pallets were damaged. Which documents do we need for a claim?'],
                ['customer' => 'Lumen Lighting', 'shipment_reference' => 'VL-484020', 'message' => 'Can the driver assemble the shelving in our showroom?'],
            ],
        ];
    }

    public function questions(): array
    {
        return [
            'What credit do customers get when a Priority Express shipment is late?',
            'How long do customers have to report hidden damage?',
            'Which documents do customers need to file a claim?',
            'What is the first response time for a critical issue?',
            'Is a booking refundable if it is cancelled 5 hours before pickup?',
            'What is the maximum liability per shipment?',
            'How long does shipper onboarding take?',
            'What is the maximum pallet weight?',
            'When does planned maintenance take place?',
            'How fast are approved claims paid?',
            'Do you offer warehouse robotics leasing?',
        ];
    }
}
