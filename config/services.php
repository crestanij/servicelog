<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'cloudflare_access' => [
        'enabled' => (bool) env('CF_ACCESS_ENABLED', false),
        'team_domain' => env('CF_ACCESS_TEAM_DOMAIN'),
        'aud' => env('CF_ACCESS_AUD'),
    ],

    'ai_vision' => [
        'driver' => env('AI_VISION_DRIVER', 'gemini'),
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_VISION_MODEL', 'gpt-4.1-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],
        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_VISION_MODEL', 'claude-sonnet-4-5'),
            'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
        ],
        'ollama' => [
            'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
            'model' => env('OLLAMA_VISION_MODEL', 'llama3.2-vision'),
        ],
    ],

    'plate_lookup' => [
        'mcp_url' => env('CARJAM_MCP_URL', 'https://www.carjam.co.nz/mcp/'),
        'mcp_api_key' => env('CARJAM_MCP_API_KEY'),
        'mcp_access_token' => env('CARJAM_MCP_ACCESS_TOKEN'),
        'auto_fetch' => (bool) env('PLATE_LOOKUP_AUTO_FETCH', true),
        'carjam_api_key' => env('CARJAM_API_KEY'),
        'carjam_test_mode' => (bool) env('CARJAM_TEST_MODE', false),
    ],


    'backups' => [
        'path' => env('BACKUP_DIR'),
    ],

];
