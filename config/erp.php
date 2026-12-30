<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Interchangeable Visual Design Styles
    |--------------------------------------------------------------------------
    | The ERP system supports five interchangeable design aesthetics.
    | Whitelist values: 'classic', 'glass', 'clay', 'bento', 'swiss'
    */
    'styles' => [
        'classic' => [
            'name' => 'Classic Corporate',
            'tagline' => 'Default Clean High-Density ERP',
            'description' => 'Crisp 1px borders, subtle drop shadows, and high-density operational telemetry.',
        ],
        'glass' => [
            'name' => 'Glassmorphism',
            'tagline' => 'Frosted Glass & Translucent Luminous Depth',
            'description' => 'Ambient gradients, 14px backdrop blur, luminous border highlights, and dark depth.',
        ],
        'clay' => [
            'name' => 'Claymorphism',
            'tagline' => 'Soft 3D Tactile Depth & Extruded Surfaces',
            'description' => 'Dual soft outer and inner bevel shadows, rounded pillowy surfaces, and tactile press states.',
        ],
        'bento' => [
            'name' => 'Bento Grid UI',
            'tagline' => 'Modular Asymmetric Tiles with Subtle Glows',
            'description' => 'Asymmetric modular hierarchy, subtle indigo card glows, hover elevation, and clean typography.',
        ],
        'swiss' => [
            'name' => 'Swiss / Editorial UI',
            'tagline' => 'International Typographic Functionalism',
            'description' => 'Zero border radius, 1px hairlines, tabular numerals, mono tracked labels, and hard shadow offsets.',
        ],
    ],
    'default_style' => 'classic',
];
