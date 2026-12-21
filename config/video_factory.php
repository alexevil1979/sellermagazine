<?php

return [
    'min_approval_score' => 75,
    'max_similarity_threshold' => 0.45,
    'min_analytics_samples' => 3,

    'rubric_weights' => [
        'hook' => 20,
        'humor_emotion' => 20,
        'visual' => 15,
        'originality' => 15,
        'clarity_15s' => 10,
        'replay_potential' => 10,
        'ad_relevance' => 5,
        'grok_prompt' => 5,
    ],

    'ad_mix_targets' => [
        'viral_entertainment' => 60,
        'soft_integration' => 25,
        'direct_promotion' => 15,
    ],

    'export' => [
        'disk' => 'local',
        'path' => 'video_factory/exports',
    ],

    'data_path' => database_path('data/video_factory'),

    'ai' => [
        'provider' => env('VIDEO_FACTORY_AI_PROVIDER', ''),
        'api_key' => env('VIDEO_FACTORY_AI_API_KEY', ''),
        'model' => env('VIDEO_FACTORY_AI_MODEL', ''),
    ],
];
