<?php

return [
    'catalog' => [
        ['key' => 'clinics.manage', 'description' => 'Create and update clinics in the organization'],
        ['key' => 'roles.manage', 'description' => 'Manage organization roles and permissions'],
        ['key' => 'users.manage', 'description' => 'Manage organization user memberships'],
        ['key' => 'audit.view', 'description' => 'View organization security audit records'],
        ['key' => 'appointments.view', 'description' => 'View and handle appointment requests'],
        ['key' => 'appointments.checkin', 'description' => 'Check in patients at the clinic'],
        ['key' => 'patients.view', 'description' => 'View patient profiles and appointment history'],
        ['key' => 'patients.manage', 'description' => 'Create patient profiles and link appointments'],
        ['key' => 'payments.view', 'description' => 'View visit receipts and daily totals'],
        ['key' => 'payments.export', 'description' => 'Export organization payment receipts'],
        ['key' => 'payments.collect', 'description' => 'Record cash received for a visit'],
        ['key' => 'products.view', 'description' => 'View product catalogue'],
        ['key' => 'products.manage', 'description' => 'Manage product catalogue'],
        ['key' => 'loyalty.view', 'description' => 'View loyalty balances'],
        ['key' => 'loyalty.manage', 'description' => 'Manage loyalty settings'],
        ['key' => 'leads.view', 'description' => 'View organization lead enquiries'],
        ['key' => 'leads.manage', 'description' => 'Assign leads and record follow-up calls'],
        ['key' => 'integrations.manage', 'description' => 'Configure organization integrations and view their execution history'],
        ['key' => 'editorial.view', 'description' => 'View the organization editorial workflow'],
        ['key' => 'editorial.draft', 'description' => 'Create and edit own editorial drafts'],
        ['key' => 'editorial.review', 'description' => 'Review, approve and publish editorial articles'],
    ],
];
