<?php

return [
    'navigation' => [
        'primary' => [
            ['key' => 'home', 'label' => 'Home', 'type' => 'link', 'route' => 'home', 'enabled' => true, 'sort_order' => 10],
            ['key' => 'about', 'label' => 'About', 'type' => 'link', 'route' => 'about', 'enabled' => true, 'sort_order' => 20],
            ['key' => 'services', 'label' => 'Services', 'type' => 'services', 'route' => 'services', 'enabled' => true, 'sort_order' => 30],
            ['key' => 'gallery', 'label' => 'Gallery', 'type' => 'link', 'route' => 'gallery', 'enabled' => true, 'sort_order' => 40],
            ['key' => 'locations', 'label' => 'Locations', 'type' => 'locations', 'route' => 'locations', 'enabled' => true, 'sort_order' => 50],
            ['key' => 'blog', 'label' => 'Blog', 'type' => 'link', 'route' => 'blog', 'enabled' => true, 'sort_order' => 60],
            ['key' => 'products', 'label' => 'Our Products', 'type' => 'link', 'route' => 'products.public', 'enabled' => true, 'sort_order' => 70],
            ['key' => 'contact', 'label' => 'Contact', 'type' => 'link', 'route' => 'contact', 'enabled' => true, 'sort_order' => 80],
        ],
        'services_label' => 'View all services',
        'services_note' => 'Not sure what treatment you need?',
        'services_cta' => 'Book a consultation',
        'appointment_cta' => 'Book Appointment',
        'locations_all_label' => 'All locations',
        'footer' => [
            'services' => [
                'label' => 'Services',
                'route' => 'services',
            ],
            'company' => [
                'label' => 'Company',
                'items' => [
                    ['label' => 'Home', 'route' => 'home'],
                    ['label' => 'About', 'route' => 'about'],
                    ['label' => 'Gallery', 'route' => 'gallery'],
                    ['label' => 'Blog', 'route' => 'blog'],
                    ['label' => 'Contact', 'route' => 'contact'],
                ],
            ],
            'help' => [
                'label' => 'Help',
                'items' => [
                    ['label' => 'Locations', 'route' => 'locations'],
                    ['label' => 'Book appointment', 'route' => 'contact', 'fragment' => 'appointment'],
                ],
            ],
            'visit_label' => 'Visit us',
        ],
    ],
];
