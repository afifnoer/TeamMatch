<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Timezone & Display Settings
    |--------------------------------------------------------------------------
    */
    'display_timezone' => env('TEAMMATCH_DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Profile & Guard Settings
    |--------------------------------------------------------------------------
    */
    'profile_completion_min' => (int) env('TEAMMATCH_PROFILE_COMPLETION_MIN', 70),

    /*
    |--------------------------------------------------------------------------
    | Standardized Options (DEC-18)
    |--------------------------------------------------------------------------
    */
    'prodi_options' => [
        'Teknik Informatika',
        'Sistem Informasi',
        'Ilmu Komputer',
        'Rekayasa Perangkat Lunak',
        'Teknik Komputer',
        'Sains Data',
        'Teknologi Informasi',
        'Teknik Elektro',
        'Desain Komunikasi Visual',
        'Manajemen',
        'Teknik Industri',
        'Ilmu Komunikasi',
        'Statistika',
    ],

    'competition_types' => [
        'Nasional',
        'Internasional',
        'Regional',
        'Internal Kampus',
        'Hackathon',
        'Riset & Karya Ilmiah',
        'Bisnis & Startup',
        'Desain & Multimedia',
    ],

    /*
    |--------------------------------------------------------------------------
    | Competition & Recruitment Limits
    |--------------------------------------------------------------------------
    */
    'landing_competitions_limit' => max(1, (int) env('TEAMMATCH_LANDING_COMPETITIONS_LIMIT', 6)),
    'student_daily_competition_limit' => (int) env('TEAMMATCH_STUDENT_DAILY_COMPETITION_LIMIT', 3),
    'default_invitation_expiry_days' => (int) env('TEAMMATCH_DEFAULT_INVITATION_EXPIRY_DAYS', 3),
    'max_invitation_expiry_days' => (int) env('TEAMMATCH_MAX_INVITATION_EXPIRY_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Recommendation Engine (MVP Rule-Based — 5 Parameters)
    |--------------------------------------------------------------------------
    */
    'recommendation' => [
        'algorithm_version' => env('TEAMMATCH_REC_VERSION', 'rule_v1.0'),
        'neutral_score' => (float) env('TEAMMATCH_REC_NEUTRAL_SCORE', 50.0),
        'cache_ttl_seconds' => (int) env('TEAMMATCH_REC_CACHE_TTL', 300),
        'default_limit' => (int) env('TEAMMATCH_REC_DEFAULT_LIMIT', 20),

        // Total weights MUST equal 1.00 (40% + 25% + 20% + 10% + 5%)
        'weights' => [
            'skill' => (float) env('TEAMMATCH_WEIGHT_SKILL', 0.40),
            'interest' => (float) env('TEAMMATCH_WEIGHT_INTEREST', 0.25),
            'availability' => (float) env('TEAMMATCH_WEIGHT_AVAILABILITY', 0.20),
            'experience' => (float) env('TEAMMATCH_WEIGHT_EXPERIENCE', 0.10),
            'prodi' => (float) env('TEAMMATCH_WEIGHT_PRODI', 0.05),
        ],
    ],
];
