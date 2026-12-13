<?php

return [
    /*
     * Exclude development-only routes from the generated Ziggy file so the
     * CI freshness check stays deterministic across testing/production.
     */
    'except' => [
        'dusk.*',
        'boost.*',
    ],
];
