<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Recommendation Engine Configuration Version
    |--------------------------------------------------------------------------
    | Increment whenever weight profiles, normalization rules, or scoring
    | heuristics change so cached results and evaluations remain reproducible.
    */
    'version' => '3.0.0-provisional',

    /*
    |--------------------------------------------------------------------------
    | Provisional Category-Adaptive Weight Profiles
    |--------------------------------------------------------------------------
    | Values are provisional defaults (not yet empirically validated).
    | They are dynamically normalized across ONLY applicable and specified
    | preference dimensions during scoring.
    */
    'profiles' => [
        'general' => [
            'budget' => 25,
            'experience' => 25,
            'atmosphere' => 20,
            'location' => 15,
            'amenities' => 10,
            'quality' => 5,
        ],
        'dining' => [
            'budget' => 25,
            'experience' => 30,
            'atmosphere' => 20,
            'location' => 10,
            'amenities' => 10,
            'quality' => 5,
        ],
        'cafes' => [
            'budget' => 25,
            'experience' => 20,
            'atmosphere' => 25,
            'location' => 10,
            'amenities' => 15,
            'quality' => 5,
        ],
        'accommodation' => [
            'budget' => 30,
            'experience' => 10,
            'atmosphere' => 15,
            'location' => 15,
            'amenities' => 25,
            'quality' => 5,
        ],
        'beaches' => [
            'budget' => 25,
            'experience' => 20,
            'atmosphere' => 20,
            'location' => 20,
            'amenities' => 10,
            'quality' => 5,
        ],
        'nature' => [
            'budget' => 20,
            'experience' => 30,
            'atmosphere' => 20,
            'location' => 15,
            'amenities' => 10,
            'quality' => 5,
        ],
        'culture' => [
            'budget' => 15,
            'experience' => 35,
            'atmosphere' => 20,
            'location' => 15,
            'amenities' => 10,
            'quality' => 5,
        ],
        'recreation' => [
            'budget' => 25,
            'experience' => 30,
            'atmosphere' => 15,
            'location' => 15,
            'amenities' => 10,
            'quality' => 5,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Category Slug -> Weight Profile Mapping
    |--------------------------------------------------------------------------
    */
    'category_profile_map' => [
        'dining' => 'dining',
        'cafes' => 'cafes',
        'beaches' => 'beaches',
        'hotels' => 'accommodation',
        'stays' => 'accommodation',
        'nature' => 'nature',
        'culture' => 'culture',
        'recreation' => 'recreation',
    ],

    /*
    |--------------------------------------------------------------------------
    | Category-Relative Soft Affordability Benchmarks (PHP)
    |--------------------------------------------------------------------------
    | Used ONLY for soft ranking when users say "affordable", "barato", or
    | "mura" without stating a numeric limit. NEVER used as hard cutoffs.
    */
    'affordability_benchmarks' => [
        'cafes' => 300,
        'dining' => 400,
        'beaches' => 450,
        'hotels' => 2500,
        'stays' => 2200,
        'nature' => 500,
        'culture' => 200,
        'recreation' => 1000,
        'general' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Bounded Evidence Confidence Weights
    |--------------------------------------------------------------------------
    */
    'evidence' => [
        'has_price' => 0.25,
        'has_description' => 0.15,
        'has_coordinates' => 0.15,
        'has_amenities_recorded' => 0.20,
        'has_atmospheres_recorded' => 0.15,
        'is_verified' => 0.10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Price Unit Compatibility Map
    |--------------------------------------------------------------------------
    | Incompatible units must never be directly compared without an explicit
    | conversion basis (such as known group size for per_person <-> per_group).
    */
    'compatible_units' => [
        'per_person' => ['per_person'],
        'per_night' => ['per_night'],
        'entrance_fee' => ['entrance_fee'],
        'day_tour' => ['day_tour', 'entrance_fee'],
        'per_cottage' => ['per_cottage'],
        'per_activity' => ['per_activity'],
        'per_group' => ['per_group'],
    ],
];
