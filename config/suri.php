<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | SURI Platform Configuration
    |--------------------------------------------------------------------------
    |
    | Central config for SURI's pluggable AI providers, models, storage, and
    | compliance knobs. Per CLAUDE.md: switching a vendor must be a config
    | change here, never a refactor. No vendor SDK call lives outside its
    | provider class — this file only selects and tunes them.
    |
    */

    'transcription' => [

        // Active transcription provider. Bind in a service provider:
        //   openai => OpenAiTranscriptionProvider (primary)
        //   speechmatics / deepgram => reserved slots (Phase 11 bench)
        'provider' => env('SURI_TRANSCRIPTION_PROVIDER', 'openai'),

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('SURI_TRANSCRIBE_MODEL', 'gpt-4o-transcribe-diarize'),
        ],

        // Max single-file size before chunking with overlap-stitch (Phase 5).
        'chunk_threshold_mb' => (int) env('SURI_TRANSCRIBE_CHUNK_MB', 25),
    ],

    'evaluation' => [

        // Active evaluation provider (Anthropic Claude is primary).
        'provider' => env('SURI_EVAL_PROVIDER', 'anthropic'),

        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),

            // Live co-pilot loop (Phase 10+): fast, cheap.
            'model_live' => env('SURI_EVAL_MODEL_LIVE', 'claude-haiku-4-5-20251001'),

            // Post-interview scorecards: deep reasoning.
            'model_scorecard' => env('SURI_EVAL_MODEL_SCORECARD', 'claude-sonnet-4-6'),
        ],
    ],

    'rubric_drafting' => [
        // 'auto' uses Anthropic when an API key is present, otherwise the Fake
        // provider — so local dev and CI run without a key. Force with 'anthropic'
        // or 'fake'.
        'provider' => env('SURI_RUBRIC_PROVIDER', 'auto'),
        'model' => env('SURI_RUBRIC_MODEL', 'claude-sonnet-4-6'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recording Storage (Cloudflare R2, S3-compatible)
    |--------------------------------------------------------------------------
    |
    | Candidate audio is sensitive personal data: signed URLs only, short TTL.
    | The 'r2' disk is defined in config/filesystems.php (Phase 4 wires intake).
    |
    */

    'storage' => [
        'disk' => env('SURI_STORAGE_DISK', 'r2'),
        // Signed-URL TTL in seconds for media access (kept short by design).
        'signed_url_ttl' => (int) env('SURI_SIGNED_URL_TTL', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compliance & Data Privacy (RA 10173 — DPA)
    |--------------------------------------------------------------------------
    |
    | Retention is enforced by a scheduled purge job (Phase 4). Default days
    | are a fallback; each org may set its own, bounded by the hard cap.
    |
    */

    'compliance' => [
        'default_retention_days' => (int) env('SURI_DEFAULT_RETENTION_DAYS', 365),
        'max_retention_days' => (int) env('SURI_MAX_RETENTION_DAYS', 730),
        // Consent is mandatory before any recording/transcription/evaluation.
        'require_consent' => (bool) env('SURI_REQUIRE_CONSENT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Access Control
    |--------------------------------------------------------------------------
    |
    | Orgs are invite-only; public registration is disabled (Phase 1). Full
    | invitation flow lands in Phase 8.
    |
    */

    'registration_enabled' => (bool) env('SURI_REGISTRATION_ENABLED', false),

];
