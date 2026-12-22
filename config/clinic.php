<?php

return [
    'name' => env('CLINIC_NAME') ?: 'Endocare Dental & Maxillofacial Clinic',
    'phone' => env('CLINIC_PHONE') ?: '7022076011',
    'email' => env('CLINIC_EMAIL'),
    'address' => env('CLINIC_ADDRESS') ?: 'Shop No. 20, Anora Kala, Faizabad Road, beside Shiv Bhandar Restaurant, Lucknow, Uttar Pradesh 226028',
    'city' => env('CLINIC_CITY', 'Lucknow'),
    'region' => env('CLINIC_REGION', 'Uttar Pradesh'),
    'country' => env('CLINIC_COUNTRY', 'IN'),
    'hours' => env('CLINIC_HOURS') ?: 'Mon–Sat: 11:00 AM–9:00 PM; Sun: 11:00 AM–5:00 PM',
    'hours_schedule' => [
        ['days' => 'Monday to Saturday', 'hours' => '11 AM – 9 PM'],
        ['days' => 'Sunday', 'hours' => '11 AM – 5 PM'],
    ],
];
