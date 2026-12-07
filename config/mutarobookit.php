<?php

return [
    'campus_name' => env('MUTARABOOKIT_CAMPUS_NAME', 'Lorem Ipsum'),
    'campus_short_name' => env('MUTARABOOKIT_CAMPUS_SHORT_NAME', 'Lorem'),
    'campus_tagline' => env('MUTARABOOKIT_CAMPUS_TAGLINE', 'Dolor Sit Amet'),
    'timezone' => env('MUTARABOOKIT_TIMEZONE', 'Asia/Makassar'),

    /*
    |--------------------------------------------------------------------------
    | Bootstrap administrator
    |--------------------------------------------------------------------------
    | The installer creates the first administrator from these values. Leave
    | them empty to skip administrator creation and add one later.
    */
    'admin' => [
        'name' => env('MUTARABOOKIT_ADMIN_NAME', 'Administrator'),
        'email' => env('MUTARABOOKIT_ADMIN_EMAIL'),
        'password' => env('MUTARABOOKIT_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Editable public copy
    |--------------------------------------------------------------------------
    | These defaults are shown until an administrator overrides them from the
    | settings screen. Group booking copy supports {{class}}, {{threshold}}
    | and {{deadline}} placeholders.
    */
    'content' => [
        'home_hero_badge' => 'Lorem ipsum dolor',
        'home_hero_subtitle' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a ante venenatis dapibus posuere velit aliquet. Donec ullamcorper nulla non metus auctor fringilla.',
        'home_how_eyebrow' => 'Lorem ipsum',
        'home_how_title' => 'Lorem ipsum dolor sit amet',
        'home_how_lecturer' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum id ligula porta felis euismod semper. Cras mattis consectetur purus sit amet fermentum.',
        'home_how_student' => 'Donec ullamcorper nulla non metus auctor fringilla. Maecenas sed diam eget risus varius blandit sit amet non magna. Nullam quis risus eget urna mollis ornare vel eu leo.',
        'group_booking_title' => 'Lorem ipsum dolor sit amet',
        'group_booking_steps' => implode("\n", [
            'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
            'Integer posuere erat a ante venenatis dapibus posuere velit aliquet.',
            'Donec ullamcorper nulla non metus auctor fringilla.',
            'Cras mattis consectetur purus sit amet fermentum.',
        ]),
        'group_booking_note' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum id ligula porta felis euismod semper.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Campus e-mail domains
    |--------------------------------------------------------------------------
    | Registration is limited to official campus addresses. Administrators can
    | override these lists at runtime from the settings screen.
    */
    'email_domains' => [
        'student' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'MUTARABOOKIT_STUDENT_EMAIL_DOMAINS',
            'student.campus.ac.id,students.campus.ac.id'
        ))))),
        'lecturer' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'MUTARABOOKIT_LECTURER_EMAIL_DOMAINS',
            'lecturer.campus.ac.id,campus.ac.id'
        ))))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Booking rules
    |--------------------------------------------------------------------------
    | These defaults can be changed by administrators from Settings. Business
    | rules are always enforced server-side.
    */
    'rules' => [
        'student_confirmation_threshold' => (int) env('MUTARABOOKIT_STUDENT_THRESHOLD', 3),
        'student_deadline_minutes' => (int) env('MUTARABOOKIT_STUDENT_DEADLINE_MINUTES', 30),
        'checkin_open_minutes' => (int) env('MUTARABOOKIT_CHECKIN_OPEN_MINUTES', 15),
        'no_show_minutes' => (int) env('MUTARABOOKIT_NO_SHOW_MINUTES', 10),
        'reminder_minutes' => (int) env('MUTARABOOKIT_REMINDER_MINUTES', 30),
        'iot_trust_minutes' => (int) env('MUTARABOOKIT_IOT_TRUST_MINUTES', 10),
        'max_booking_hours' => (int) env('MUTARABOOKIT_MAX_BOOKING_HOURS', 6),
        'open_hour' => (int) env('MUTARABOOKIT_OPEN_HOUR', 6),
        'close_hour' => (int) env('MUTARABOOKIT_CLOSE_HOUR', 22),
    ],

    'iot' => [
        'enabled' => (bool) env('MUTARABOOKIT_IOT_ENABLED', true),
        'heartbeat_timeout_minutes' => (int) env('MUTARABOOKIT_IOT_HEARTBEAT_TIMEOUT', 5),
    ],

    'broadcasting' => [
        'enabled' => (bool) env('MUTARABOOKIT_BROADCAST_ENABLED', false),
    ],
];
