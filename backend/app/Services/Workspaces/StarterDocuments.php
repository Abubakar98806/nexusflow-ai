<?php

namespace App\Services\Workspaces;

/**
 * The documents a new workspace starts with, so the assistant can answer its
 * first questions right away.
 */
class StarterDocuments
{
    /**
     * @return list<array{title: string, category: string, content: string}>
     */
    public function for(string $workspaceName): array
    {
        return [
            [
                'title' => 'Getting Started with NexusFlow AI',
                'category' => 'Onboarding',
                'content' => <<<'MARKDOWN'
                    # Getting Started with NexusFlow AI

                    ## Build your knowledge base

                    Add policies, price lists and procedures as text or markdown files. Each document is split into passages and indexed right away, so the assistant can use it in its next answer.

                    - Use headings, because every passage keeps the heading it belongs to.
                    - Keep one topic per document, for example one file for refunds and one for delivery times.
                    - Delete outdated documents so the assistant does not quote them.

                    ## Ask questions

                    The assistant answers only from your documents and cites the passage behind every statement. When the documents do not cover a question, the conversation is flagged for a teammate instead of being answered with a guess.

                    ## Automate follow-up

                    Workflows connect a trigger to steps such as classifying a message, answering from the knowledge base, assigning a lead or notifying the team. Every run keeps a trace that shows what each step received and returned.

                    ## Roles in your workspace

                    | Role | What they can do |
                    | --- | --- |
                    | Admin | Manage documents, workflows and leads |
                    | Agent | Add documents, ask questions, run workflows and update leads |
                    | Viewer | Read documents, workflows, leads and analytics |
                    MARKDOWN,
            ],
            [
                'title' => 'Customer Support Guidelines',
                'category' => 'Support',
                'content' => <<<MARKDOWN
                    # Customer Support Guidelines

                    This is a starting point for the support team at {$workspaceName}. Replace the targets below with your own commitments.

                    ## Response targets

                    | Priority | First response | Update frequency |
                    | --- | --- | --- |
                    | Urgent | 1 hour | Every 2 hours |
                    | High | 4 hours | Once a day |
                    | Normal | 1 business day | Every 3 business days |

                    ## Escalation

                    Escalate to a workspace admin when a customer reports a security concern, asks to cancel, or has waited longer than the response target. Include the customer's name, a summary of the issue and what has been tried so far.

                    ## Tone of voice

                    Be direct and polite. Say what happens next and when, and confirm the outcome with the customer before closing the conversation.
                    MARKDOWN,
            ],
        ];
    }
}
