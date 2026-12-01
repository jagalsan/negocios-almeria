<?php

return [
    'owner_name' => env('LEGAL_OWNER_NAME', 'Negocios Almería'),
    'trade_name' => env('LEGAL_TRADE_NAME', 'Negocios Almería'),
    'tax_id' => env('LEGAL_OWNER_NIF'),
    'address' => env('LEGAL_OWNER_ADDRESS'),
    'email' => env('LEGAL_OWNER_EMAIL', 'contacto@negociosalmeria.com'),
    'registry' => env('LEGAL_REGISTRY'),
    'jurisdiction' => env('LEGAL_JURISDICTION', 'Almería'),
    'founder_name' => env('LEGAL_FOUNDER_NAME'),
    'founder_url' => env('LEGAL_FOUNDER_URL'),
    'editor_companies' => array_filter(explode(',', env('LEGAL_EDITOR_COMPANIES', 'la-cochera-studio'))),
];
