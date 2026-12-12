<?php

return [
    'enabled' => (bool) env('CRM_GEO_ENFORCEMENT', false),

    // Exact ingress peers, not an arbitrary Forwarded header or all IPs.
    'proxy_cidrs' => array_values(array_filter(array_map('trim', explode(',', (string) env('CRM_GEO_PROXY_CIDRS', ''))))),

    // Set by the ingress after replacing any client-supplied value. Never commit it.
    'edge_secret' => env('CRM_GEO_EDGE_SECRET'),

    // European states and territories, including the UK, Ukraine, and Cyprus;
    // exclude Russia and Belarus. GB is the code for the whole United Kingdom.
    'allowed_countries' => explode(' ', 'AD AL AT AX BA BE BG CH CY CZ DE DK EE ES FI FO FR GB GG GI GR HR HU IE IM IS IT JE LI LT LU LV MC MD ME MK MT NL NO PL PT RO RS SE SI SJ SK SM UA VA XK'),
];
