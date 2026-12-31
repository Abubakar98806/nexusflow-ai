<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Workspace isolation
    |--------------------------------------------------------------------------
    */

    'workspace_header' => 'X-Workspace-Slug',

    /*
    |--------------------------------------------------------------------------
    | Seeded accounts
    |--------------------------------------------------------------------------
    |
    | Passwords given to the accounts created by the database seeder: one for
    | the platform owner, who reaches every workspace, and one for the members
    | of the workspaces. In production the seeder refuses to run until both are
    | set to values of their own.
    |
    */

    'seed_owner_password' => env('SEED_OWNER_PASSWORD') ?: (env('SEED_USER_PASSWORD') ?: 'password'),
    'seed_user_password' => env('SEED_USER_PASSWORD') ?: 'password',

    /*
    |--------------------------------------------------------------------------
    | Answer engine
    |--------------------------------------------------------------------------
    |
    | "auto" uses OpenAI when its key is set, then Gemini, and otherwise the
    | built-in extractive engine, which needs no network access and no key.
    | The extractive engine also takes over whenever a provider call fails.
    |
    | Supported: "auto", "openai", "gemini", "local"
    |
    */

    'ai' => [
        'provider' => env('AI_PROVIDER') ?: 'auto',
        'timeout' => (int) (env('AI_TIMEOUT') ?: 25),
        'max_output_tokens' => (int) (env('AI_MAX_OUTPUT_TOKENS') ?: 2048),
        'history_messages' => 6,

        // The built-in engine hands questions it is less sure of than this to a person.
        'confidence_threshold' => (float) (env('AI_CONFIDENCE_THRESHOLD') ?: 0.45),

        'openai' => [
            'key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL') ?: 'gpt-6-luna',
            'base_url' => env('OPENAI_BASE_URL') ?: 'https://api.openai.com/v1',
        ],

        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
            'base_url' => env('GEMINI_BASE_URL') ?: 'https://generativelanguage.googleapis.com/v1beta',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Knowledge base
    |--------------------------------------------------------------------------
    */

    'knowledge' => [
        'chunk_characters' => 900,
        'max_content_characters' => 400_000,
        'max_upload_kilobytes' => 8192,
        'top_chunks' => 4,

        // Equivalent wording, so a question does not have to use the document's own terms.
        'synonyms' => [
            ['refund', 'reimbursement', 'reimburse', 'money back', 'credit'],
            ['cancel', 'cancellation', 'terminate', 'termination'],
            ['sla', 'service level', 'uptime', 'availability'],
            ['price', 'pricing', 'cost', 'fee', 'charge', 'rate'],
            ['respond', 'response', 'reply', 'answer'],
            ['ship', 'shipment', 'delivery', 'deliver', 'freight', 'consignment'],
            ['late', 'delay', 'overdue'],
            ['damage', 'broken', 'lost', 'loss'],
            ['onboard', 'onboarding', 'setup', 'implementation', 'activation'],
            ['kyc', 'verification', 'verify', 'identity'],
            ['escalate', 'escalation', 'urgent', 'critical'],
            ['document', 'paperwork', 'file'],
            ['security', 'encryption', 'encrypt'],
            ['customer', 'client'],
            ['maximum', 'limit', 'exceed', 'cap'],
            ['weight', 'kg', 'heavy'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Workflow engine
    |--------------------------------------------------------------------------
    */

    'workflows' => [
        'max_nodes' => 50,
        'max_edges' => 100,
        'max_http_nodes' => 5,
        'max_payload_characters' => 32_000,
        'http_timeout' => 8,
    ],

];
