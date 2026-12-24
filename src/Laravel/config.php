<?php

return [
    // The app reads /{prefix}/manifest and /{prefix}/pages/{name}.
    'prefix' => 'api/pixavel',

    // Add your own guard, e.g. ['api', 'auth:sanctum'], unless guests may see the pages.
    // A page with a permission() stays hidden from guests either way.
    'middleware' => ['api'],

    // For an app with a login page, whose guests may ask for pages too: leave the guard out
    // of `middleware` and name it here, such as 'sanctum'.
    'guard' => null,

    // Languages the pages can be had in, the one they are written in first: ['en', 'ne'].
    // Texts come from lang/ne.json; `php artisan pixavel:texts ne` puts them there for you.
    'languages' => [],

    // Changes that are on screen at once: Pixavel::changed('orders'). This uses Laravel's own
    // broadcasting, so set that up first, with Reverb or Pusher.
    'live' => [
        'enabled' => env('PIXAVEL_LIVE', true),

        // Where the app connects, if that is not where your server does.
        'host' => env('PIXAVEL_LIVE_HOST'),
        'port' => env('PIXAVEL_LIVE_PORT'),
        'scheme' => env('PIXAVEL_LIVE_SCHEME'),

        // Only the names of topics are sent, never data. If even those are nobody's business,
        // say true, and who may listen in routes/channels.php:
        // Broadcast::channel('pixavel.orders.{id}', fn (User $user, int $id) => ...);
        'private' => false,
    ],

    // Page classes. They can also be added from a service provider with Pixavel::register().
    'pages' => [],
];
