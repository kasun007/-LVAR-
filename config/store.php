<?php

declare(strict_types=1);

/*
| Store-wide decisions that are still open (REQUIREMENTS section 10).
| Each lives here and nowhere else, so changing one is a one-line edit.
*/

return [

    // Set in type, with no logo, until the client confirms the brand.
    // APP_NAME also reaches the browser as VITE_APP_NAME for page titles.
    'name' => env('APP_NAME', 'Luxury Fashion'),

    // Orders can be placed without an account (CHK-7).
    'guest_checkout' => (bool) env('STORE_GUEST_CHECKOUT', true),

    'currency' => 'LKR',

    // Shown on the contact page (PAGE-4). Placeholders until the client
    // confirms them (REQUIREMENTS section 10).
    'business' => [
        'address' => env('STORE_ADDRESS', '12 Flower Road, Colombo 07'),
        'phone' => env('STORE_PHONE', '011 234 5678'),
        'email' => env('STORE_EMAIL', 'hello@luxuryfashion.lk'),
        'hours' => env('STORE_HOURS', 'Monday to Saturday, 9am to 6pm'),
        'placeholder' => (bool) env('STORE_BUSINESS_PLACEHOLDER', true),
    ],

    // The admin area needs two-factor sign-in (DESIGN section 7). Turn this
    // off only on a local machine, to try the admin area quickly.
    'admin_two_factor' => (bool) env('STORE_ADMIN_TWO_FACTOR', true),

    // Where alerts about payments that need a person go (DESIGN section 5).
    'admin_email' => env('STORE_ADMIN_EMAIL', 'admin@example.com'),

    // Product photographs: the public disk locally, S3-compatible in production.
    'image_disk' => env('IMAGE_DISK', 'public'),

    'country' => 'LK',

    // Dates are stored in UTC and shown, and grouped in reports, in this zone.
    'timezone' => 'Asia/Colombo',

    /*
    | Shown above the header until an admin sets it in the dashboard
    | (NAV-6, phase 3). Set 'text' to null to hide the bar.
    */
    'announcement' => [
        'text' => 'Discover the new collection',
        'href' => '/collections',
    ],

];
