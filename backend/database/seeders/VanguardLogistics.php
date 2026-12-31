<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Enums\WorkspaceStatus;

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
            ['title' => 'Freight Service Level Agreement', 'category' => 'SLA', 'file' => 'vanguard-sla.md', 'author' => 'Marcus Reyes'],
            ['title' => 'Refund and Cargo Claims Policy', 'category' => 'Policy', 'file' => 'vanguard-refunds.md', 'author' => 'Marcus Reyes'],
            ['title' => 'Shipper Onboarding SOP', 'category' => 'Onboarding', 'file' => 'vanguard-onboarding.md', 'author' => 'Priya Nair'],
            ['title' => 'Rate Card and Surcharges', 'category' => 'Pricing', 'file' => 'vanguard-rates.md', 'author' => 'Tom Lindqvist'],
            ['title' => 'Temperature Controlled Freight Guide', 'category' => 'Operations', 'file' => 'vanguard-cold-chain.md', 'author' => 'Priya Nair'],
            ['title' => 'Cross-Border and Customs Checklist', 'category' => 'Compliance', 'file' => 'vanguard-customs.md', 'author' => 'Priya Nair'],
            ['title' => 'Booking API and Integrations', 'category' => 'Integrations', 'file' => 'vanguard-api.md', 'author' => 'Marcus Reyes'],
            ['title' => 'Dangerous Goods Policy', 'category' => 'Compliance', 'file' => 'vanguard-hazmat.md', 'author' => 'Marcus Reyes'],
            ['title' => 'Warehouse Storage and Handling Terms', 'category' => 'Operations', 'file' => 'vanguard-warehousing.md', 'author' => 'Tom Lindqvist'],
            ['title' => 'Customer Support Playbook', 'category' => 'Support', 'file' => 'vanguard-support.md', 'author' => 'Priya Nair'],
        ];
    }

    public function leads(): array
    {
        return [
            $this->lead('Kevin Osei', 'Brightline Medical Supply', 'Head of Procurement', 450, 'website', LeadStatus::New, 156_000, 'We need a carrier for medical devices and want to get started this month. Please send a proposal with cold chain options.'),
            $this->lead('Marta Kowalska', 'Baltic Home Decor', 'Import Manager', 190, 'website', LeadStatus::New, 48_000, 'Could you send a quote for weekly shipments from Newark to Toronto? We need customs clearance included.'),
            $this->lead('Dana Whitfield', 'Northwind Appliances', 'VP Supply Chain', 1800, 'referral', LeadStatus::Qualified, 240_000, 'We are ready to move forward with two regional lanes and would like to sign the contract this quarter. The proposal looked great.'),
            $this->lead('Luis Ortega', 'Ortega Tile and Stone', 'Owner', 28, 'website', LeadStatus::New, 9_500, 'What does it cost to ship heavy pallets twice a month within Texas?'),
            $this->lead('Omar Haddad', 'Crescent Foods', 'Director of Logistics', 640, 'website', LeadStatus::Proposal, 185_000, 'Could you send a quote for temperature controlled freight, about 40 pallets a week? We have budget approved for this quarter.'),
            $this->lead('Aisha Rahman', 'Lumen Lighting', 'Supply Chain Analyst', 210, 'linkedin', LeadStatus::New, 27_000, 'I am comparing carriers for a report. Could you share an overview of your service areas?'),
            $this->lead('Sofia Lindgren', 'Nordhaus Furniture', 'Logistics Manager', 320, 'trade_show', LeadStatus::Contacted, 72_000, 'It was good to meet your team at the trade fair. What are your rates for palletised road freight from Chicago to Denver?'),
            $this->lead('Theo Marchetti', 'Marchetti Fine Foods', 'Chief Operating Officer', 760, 'partner', LeadStatus::Qualified, 198_000, 'Your cold chain guide is impressive. We are ready to roll out chilled deliveries to 60 stores and need a start date this quarter.'),
            $this->lead('Colin Burke', 'Burke Event Rentals', 'Coordinator', 18, 'website', LeadStatus::New, 6_000, 'Do you handle one-off moves for events on weekends?'),
            $this->lead('Hannah Vogel', 'Vogel Automotive Parts', 'Chief Operating Officer', 2300, 'partner', LeadStatus::Proposal, 410_000, 'Impressed by your on-time numbers. Procurement is ready to go ahead with the rollout, so please confirm a start date.'),
            $this->lead('Rachel Kim', 'Pacific Outdoor Gear', 'Operations Lead', 140, 'email_campaign', LeadStatus::Contacted, 38_000, 'Does your booking API integrate with NetSuite? We would like shipments to be created from our sales orders.'),
            $this->lead('Samuel Adeyemi', 'Adeyemi Textiles', 'Managing Director', 95, 'website', LeadStatus::New, 33_000, 'Please share your volume discount tiers. We move around 60 pallets a month.'),
            $this->lead('Yuki Tanaka', 'Tanaka Precision Tools', 'IT Manager', 370, 'website', LeadStatus::Qualified, 64_000, 'We run SAP and need webhook updates for every scan. Can your API connect to our ERP?'),
            $this->lead('Ben Carver', 'Carver and Sons Brewing', 'Warehouse Lead', 60, 'website', LeadStatus::Contacted, 14_000, 'Our last two deliveries were late and nobody called us. This is a real problem for our stores.'),
            $this->lead('Claire Dubois', 'Atelier Dubois', 'Head of Operations', 260, 'linkedin', LeadStatus::Contacted, 81_000, 'What would warehousing plus delivery cost for about 300 pallets a month in Newark?'),
            $this->lead('Peter Novak', 'Novak Industrial', 'Director of Operations', 980, 'referral', LeadStatus::Won, 220_000, 'Thanks for the smooth kickoff. We are happy to sign the annual contract.'),
            $this->lead('Nina Castellano', 'Harborview Pharmacy Group', 'Director of Procurement', 1250, 'referral', LeadStatus::Proposal, 325_000, 'The pilot proposal is excellent. Our board wants to sign a two-year contract, and the deadline is the end of month.'),
            $this->lead('Marcus Bell', 'Bell Cycle Works', 'Founder', 22, 'website', LeadStatus::Contacted, 12_000, 'Can you deliver bicycles fully assembled? Just looking for some information at this point.'),
            $this->lead('Ingrid Solberg', 'Solberg Marine Supply', 'Logistics Director', 540, 'trade_show', LeadStatus::Qualified, 134_000, 'We are keen to buy a combined road and storage package. Which contract length do you recommend?'),
            $this->lead('Victor Ramos', 'Ramos Building Materials', 'Purchasing Manager', 430, 'email_campaign', LeadStatus::Contacted, 58_000, 'What are your rates for loads above 1,000 kg per pallet, and is there a discount for daily pickups?'),
            $this->lead('Alicia Grant', 'Grantham Paper', 'Chief Procurement Officer', 1600, 'partner', LeadStatus::Won, 290_000, 'Great service so far. We are pleased to sign and would like to add the Dallas lane next quarter.'),
            $this->lead('Jonas Weber', 'Weber Laborbedarf', 'Head of Supply Chain', 380, 'website', LeadStatus::Qualified, 112_000, 'We want to purchase temperature controlled capacity for laboratory equipment. Please prepare a proposal.'),
            $this->lead('Priscilla Moore', 'Moore and Daughters Bakery', 'Owner', 35, 'email_campaign', LeadStatus::Contacted, 8_500, 'Do you deliver before 7 in the morning? Some general information about time slots would be helpful.'),
            $this->lead('Faisal Qureshi', 'Gulf Electronics Trading', 'Vice President Operations', 890, 'linkedin', LeadStatus::Proposal, 268_000, 'We received your quote and the pricing works for us. Please send the contract so we can go ahead with lithium battery shipments.'),
            $this->lead('Grace Miller', 'Harvest Lane Organics', 'Founder', 45, 'email_campaign', LeadStatus::Lost, 11_000, 'Your rates are too expensive for our volume, so we want to cancel the application.'),
            $this->lead('Tobias Lange', 'Lange Kitchen Systems', 'Operations Manager', 310, 'trade_show', LeadStatus::Won, 96_000, 'The integration with Dynamics works well and the team is happy. We signed the contract last week.'),
            $this->lead('Renee Fontaine', 'Fontaine Wine Imports', 'Import Director', 150, 'referral', LeadStatus::Qualified, 87_000, 'We need customs support for wine imports and are ready to sign once the certificate of origin process is clear.'),
            $this->lead('Derek Holloway', 'Holloway Sports', 'Buyer', 75, 'website', LeadStatus::Lost, 19_000, 'We had an issue with the slow response to our request and decided to stay with our current carrier.'),
            $this->lead('Mina Park', 'Seoul Garden Markets', 'Supply Chain Director', 680, 'partner', LeadStatus::Won, 174_000, 'Excellent start. The contract for chilled deliveries is signed and our stores are impressed.'),
            $this->lead('Owen Fletcher', 'Fletcher Farm Equipment', 'Parts Manager', 240, 'website', LeadStatus::Contacted, 44_000, 'Can you handle oversized parts, and what does lift gate delivery cost?'),
        ];
    }

    public function workflows(): array
    {
        return [
            // The last one is listed first.
            [
                'name' => 'Unanswered Question Handover',
                'description' => 'Tells the managers when the Copilot could not answer a question, so the knowledge base can be completed.',
                'trigger_type' => TriggerType::ConversationEscalated,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'Question handed over', 0, 0, ['required_fields' => ['question', 'asked_by']]),
                    self::node('classify', 'ai_classify', 'Read what it is about', 0, 125, ['text' => '{{trigger.question}}']),
                    self::node('notify', 'notify_team', 'Tell the managers', 0, 250, [
                        'recipients' => 'admins',
                        'subject' => 'The Copilot had no answer for {{trigger.asked_by}}',
                        'message' => "Question: {{trigger.question}}\n\nTopic: {{nodes.classify.intent}}. Add a document that answers it.",
                    ]),
                ],
                'edges_json' => [
                    self::edge('trigger', 'classify'),
                    self::edge('classify', 'notify'),
                ],
            ],
            [
                'name' => 'Delayed Shipment Response',
                'description' => 'Looks up the right policy for a shipment complaint and hands the team a cited reply.',
                'trigger_type' => TriggerType::Webhook,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'Shipment complaint received', 0, 0, ['required_fields' => ['customer', 'shipment_reference', 'message']]),
                    self::node('classify', 'ai_classify', 'Read sentiment', 0, 125, ['text' => '{{trigger.message}}']),
                    self::node('answer', 'ai_answer', 'Find the policy', 0, 250, ['question' => '{{trigger.message}}']),
                    self::node('is-covered', 'condition', 'Covered by a policy', 0, 375, ['field' => '{{nodes.answer.grounded}}', 'operator' => 'equals', 'value' => true]),
                    self::node('notify-agents', 'notify_team', 'Send reply to agents', -145, 515, [
                        'recipients' => 'agents',
                        'subject' => 'Suggested reply for {{trigger.customer}} ({{trigger.shipment_reference}})',
                        'message' => "Sentiment: {{nodes.classify.sentiment}}\n\n{{nodes.answer.answer}}",
                    ]),
                    self::node('notify-admins', 'notify_team', 'Escalate to management', 145, 515, [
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
            [
                'name' => 'High-Intent Lead Routing',
                'description' => 'Sends strong leads to the agent with the fewest open leads and keeps the rest in nurturing.',
                'trigger_type' => TriggerType::LeadCreated,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'New lead arrives', 0, 0, ['required_fields' => ['lead_id']]),
                    self::node('classify', 'ai_classify', 'Read sentiment and intent', 0, 125, ['text' => '{{lead.message}}']),
                    self::node('is-hot', 'condition', 'Score is 70 or higher', 0, 250, ['field' => '{{lead.score}}', 'operator' => 'greater_or_equal', 'value' => 70]),
                    self::node('assign', 'assign_lead', 'Assign to available agent', -145, 390, []),
                    self::node('qualify', 'update_lead', 'Mark as qualified', -145, 515, ['status' => 'qualified', 'note' => 'Routed automatically. Intent: {{nodes.classify.intent}}, sentiment: {{nodes.classify.sentiment}}.']),
                    self::node('notify', 'notify_team', 'Notify the agent', -145, 640, [
                        'recipients' => 'assigned_agent',
                        'subject' => 'New high-intent lead: {{lead.company}}',
                        'message' => "{{lead.name}} from {{lead.company}} scored {{lead.score}}.\n\nMessage: {{lead.message}}",
                    ]),
                    self::node('nurture', 'update_lead', 'Keep in nurturing', 145, 390, ['note' => 'Score {{lead.score}} is below the routing threshold. Added to nurturing.']),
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
                'name' => 'Website Enquiry Intake',
                'description' => 'Turns the website form into a scored lead, looks up an answer to the question and routes strong leads at once.',
                'trigger_type' => TriggerType::Webhook,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'Website form submitted', 0, 0, ['required_fields' => ['name', 'email', 'company', 'message']]),
                    self::node('create', 'create_lead', 'Create and score the lead', 0, 125, [
                        'name' => '{{trigger.name}}',
                        'email' => '{{trigger.email}}',
                        'company' => '{{trigger.company}}',
                        'job_title' => '{{trigger.job_title}}',
                        'message' => '{{trigger.message}}',
                        'source' => 'website',
                    ]),
                    self::node('answer', 'ai_answer', 'Look up an answer', 0, 250, ['question' => '{{trigger.message}}']),
                    self::node('is-hot', 'condition', 'Score is 70 or higher', 0, 375, ['field' => '{{lead.score}}', 'operator' => 'greater_or_equal', 'value' => 70]),
                    self::node('assign', 'assign_lead', 'Assign to available agent', -145, 515, []),
                    self::node('notify', 'notify_team', 'Send lead and suggested reply', -145, 640, [
                        'recipients' => 'assigned_agent',
                        'subject' => 'Website lead: {{lead.company}}, score {{lead.score}}',
                        'message' => "{{lead.name}} wrote: {{lead.message}}\n\nSuggested reply:\n{{nodes.answer.answer}}",
                    ]),
                    self::node('nurture', 'update_lead', 'Keep in nurturing', 145, 515, ['note' => 'Score {{lead.score}} is below the routing threshold. Added to nurturing.']),
                ],
                'edges_json' => [
                    self::edge('trigger', 'create'),
                    self::edge('create', 'answer'),
                    self::edge('answer', 'is-hot'),
                    self::edge('is-hot', 'assign', 'true', 'Yes'),
                    self::edge('assign', 'notify'),
                    self::edge('is-hot', 'nurture', 'false', 'No'),
                ],
            ],
        ];
    }

    public function runPayloads(): array
    {
        return [
            'Website Enquiry Intake' => [
                self::enquiry('Kevin Osei', 'Brightline Medical Supply', 'We need a carrier for medical devices and want to get started this month. Which certificates does your cold chain have?'),
                self::enquiry('Omar Haddad', 'Crescent Foods', 'Could you send a quote for this quarter? We have budget approved. What does temperature controlled freight cost?'),
                self::enquiry('Luis Ortega', 'Ortega Tile and Stone', 'What does it cost to ship heavy pallets twice a month within Texas?'),
                self::enquiry('Samuel Adeyemi', 'Adeyemi Textiles', 'Which volume discount applies to 60 pallets a month?'),
            ],
            'Delayed Shipment Response' => [
                ['customer' => 'Carver and Sons Brewing', 'shipment_reference' => 'VL-482913', 'message' => 'Our Priority Express shipment arrived 6 hours late. What credit do we receive?'],
                ['customer' => 'Crescent Foods', 'shipment_reference' => 'VL-483377', 'message' => 'Two pallets were damaged. Which documents do we need for a claim?'],
                ['customer' => 'Lumen Lighting', 'shipment_reference' => 'VL-484020', 'message' => 'Can the driver assemble the shelving in our showroom?'],
                // Sent without a message, so the run fails.
                ['customer' => 'Burke Event Rentals', 'shipment_reference' => 'VL-484377'],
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
            'Which volume discount applies to 250 pallets a month?',
            'How high is the fuel surcharge?',
            'Which documents are needed for customs clearance?',
            'What happens when the temperature leaves the agreed range?',
            'Can we ship lithium batteries?',
            'How many API requests per minute are allowed?',
            'What does storage cost per pallet?',
            'Until when can a delivery address be changed?',
            'How long is a shipping label valid?',
            'Do you offer warehouse robotics leasing?',
            'Can we pay invoices with cryptocurrency?',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function enquiry(string $name, string $company, string $message): array
    {
        return ['name' => $name, 'email' => self::email($name, $company), 'company' => $company, 'message' => $message];
    }
}
