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

    // Page classes. They can also be added from a service provider with Pixavel::register().
    'pages' => [],
];
