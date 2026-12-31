<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Enums\WorkspacePlan;
use App\Enums\WorkspaceStatus;

class FinBridgeCapital implements WorkspaceBlueprint
{
    use BuildsBlueprint;

    public function workspace(): array
    {
        return [
            'name' => 'FinBridge Capital',
            'slug' => 'finbridge-capital',
            'industry' => 'Financial Services',
            'plan' => WorkspacePlan::Enterprise,
            'status' => WorkspaceStatus::Active,
            'mrr_cents' => 685_000,
            'timezone' => 'America/New_York',
        ];
    }

    public function users(): array
    {
        return [
            ['name' => 'Victoria Langford', 'email' => 'victoria.langford@finbridge-capital.example', 'role' => UserRole::Admin, 'job_title' => 'Head of Client Services'],
            ['name' => 'Daniel Okafor', 'email' => 'daniel.okafor@finbridge-capital.example', 'role' => UserRole::Agent, 'job_title' => 'Relationship Manager'],
            ['name' => 'Mei Chen', 'email' => 'mei.chen@finbridge-capital.example', 'role' => UserRole::Agent, 'job_title' => 'Client Support Specialist'],
            ['name' => 'Robert Hale', 'email' => 'robert.hale@finbridge-capital.example', 'role' => UserRole::Viewer, 'job_title' => 'Risk Analyst'],
        ];
    }

    public function documents(): array
    {
        return [
            ['title' => 'Enterprise Client Support SLA', 'category' => 'SLA', 'file' => 'finbridge-sla.md', 'author' => 'Victoria Langford'],
            ['title' => 'Fee Refund and Dispute Policy', 'category' => 'Policy', 'file' => 'finbridge-refunds.md', 'author' => 'Victoria Langford'],
            ['title' => 'Client Onboarding and KYC SOP', 'category' => 'Onboarding', 'file' => 'finbridge-onboarding.md', 'author' => 'Daniel Okafor'],
            ['title' => 'Business Lending Rate Card', 'category' => 'Pricing', 'file' => 'finbridge-lending.md', 'author' => 'Daniel Okafor'],
            ['title' => 'Corporate Card Programme', 'category' => 'Policy', 'file' => 'finbridge-cards.md', 'author' => 'Mei Chen'],
            ['title' => 'Information Security Overview', 'category' => 'Security', 'file' => 'finbridge-security.md', 'author' => 'Victoria Langford'],
        ];
    }

    public function leads(): array
    {
        return [
            $this->lead('Jonathan Pierce', 'Meridian Health Group', 'Chief Financial Officer', 3200, 'referral', LeadStatus::Proposal, 480_000, 'The board approved the treasury project. We are ready to sign and would like to get started this month.'),
            $this->lead('Amara Diallo', 'Sahel Renewables', 'Finance Director', 540, 'partner', LeadStatus::Qualified, 260_000, 'Please send a proposal for a $12M credit line. We are confident this is a good fit and the deadline for financing is near.'),
            $this->lead('Stefan Brandt', 'Brandt Maschinenbau', 'Head of Treasury', 1450, 'website', LeadStatus::Contacted, 195_000, 'What are your fees for SEPA and cross-border payments at around 900 transactions a month?'),
            $this->lead('Laura Simmons', 'Simmons Property Partners', 'Managing Partner', 85, 'referral', LeadStatus::Qualified, 120_000, 'We want to buy the reporting package and roll out to four entities. Which contract length do you recommend?'),
            $this->lead('Rahul Mehta', 'Kestrel Software', 'VP Finance', 410, 'website', LeadStatus::New, 98_000, 'Do you offer an API and single sign-on? We would need to integrate payouts with our ERP before the end of month.'),
            $this->lead('Isabelle Laurent', 'Maison Laurent', 'Controller', 160, 'email_campaign', LeadStatus::Contacted, 42_000, 'Could you share pricing for the reporting portal without the payments module?'),
            $this->lead('Greg Dawson', 'Dawson Freight Lines', 'Owner', 75, 'website', LeadStatus::Lost, 30_000, 'The application was slow and the requests for documents were confusing. We decided to cancel.'),
            $this->lead('Nadia Karim', 'Oasis Hospitality', 'Chief Executive Officer', 890, 'conference', LeadStatus::Proposal, 310_000, 'Excellent presentation last week. Our procurement team is ready to go ahead once the contract is reviewed.'),
            $this->lead('Walter Finch', 'Finch Advisory', 'Consultant', 6, 'website', LeadStatus::New, 5_000, 'I would like some general information about your lending products for a client.'),
            $this->lead('Camila Torres', 'Andes Coffee Traders', 'Finance Manager', 130, 'partner', LeadStatus::Contacted, 55_000, 'We had an issue with a missed wire cut-off at our current bank. How do you handle urgent transfers?'),
            $this->lead('Erik Johansson', 'Fjord Marine Equipment', 'Group Treasurer', 1100, 'linkedin', LeadStatus::New, 175_000, 'Interested in your multi-currency accounts. Please send a quote, including volume discount options.'),
            $this->lead('Patricia Gomez', 'Clearwater Utilities', 'Director of Finance', 2600, 'referral', LeadStatus::Won, 365_000, 'Great onboarding experience so far. The contract is signed and we are happy to recommend you.'),
        ];
    }

    public function workflows(): array
    {
        return [
            [
                'name' => 'Compliance Inquiry Triage',
                'description' => 'Answers client questions from approved policies and sends uncertain cases to the head of client services.',
                'trigger_type' => TriggerType::Webhook,
                'is_active' => true,
                'nodes_json' => [
                    self::node('trigger', 'trigger', 'Client question received', 0, 0, ['required_fields' => ['client', 'question']]),
                    self::node('answer', 'ai_answer', 'Search approved policies', 0, 125, ['question' => '{{trigger.question}}']),
                    self::node('is-certain', 'condition', 'Confidence is 60% or higher', 0, 250, ['field' => '{{nodes.answer.confidence_score}}', 'operator' => 'greater_or_equal', 'value' => 0.6]),
                    self::node('notify-agents', 'notify_team', 'Send suggested reply', -145, 390, [
                        'recipients' => 'agents',
                        'subject' => 'Suggested reply for {{trigger.client}}',
                        'message' => "Question: {{trigger.question}}\n\n{{nodes.answer.answer}}",
                    ]),
                    self::node('notify-admins', 'notify_team', 'Request manual review', 145, 390, [
                        'recipients' => 'admins',
                        'subject' => 'Manual review needed for {{trigger.client}}',
                        'message' => "Question: {{trigger.question}}\n\nConfidence: {{nodes.answer.confidence_score}}",
                    ]),
                ],
                'edges_json' => [
                    self::edge('trigger', 'answer'),
                    self::edge('answer', 'is-certain'),
                    self::edge('is-certain', 'notify-agents', 'true', 'Yes'),
                    self::edge('is-certain', 'notify-admins', 'false', 'No'),
                ],
            ],
        ];
    }

    public function runPayloads(): array
    {
        return [
            'Compliance Inquiry Triage' => [
                ['client' => 'Meridian Health Group', 'question' => 'Which documents are needed for KYC verification?'],
                ['client' => 'Brandt Maschinenbau', 'question' => 'How often is a high-risk client reviewed?'],
                ['client' => 'Oasis Hospitality', 'question' => 'What is the early termination fee in the first 12 months?'],
                ['client' => 'Kestrel Software', 'question' => 'Can we hold digital assets in custody with you?'],
                // Sent without a question, so the run fails.
                ['client' => 'Fjord Marine Equipment'],
            ],
        ];
    }

    public function questions(): array
    {
        return [
            'What is the first response time for a P1 incident?',
            'What is the cut-off time for domestic wire transfers?',
            'Which documents are needed for KYC verification?',
            'Who approves a refund above $25,000?',
            'How long do clients have to report an unauthorized transaction?',
            'What is the early termination fee in the first 12 months?',
            'How are identity documents stored?',
            'What service credit applies when uptime falls below 99.5%?',
            'How often is a high-risk client reviewed?',
            'Within how many days must a fee refund request arrive?',
            'What is the origination fee for a loan?',
            'How long does a lending decision take?',
            'How can a lost card be blocked?',
            'How often are backups taken?',
            'Which security certifications do you hold?',
            'Can clients trade cryptocurrency futures?',
        ];
    }
}
