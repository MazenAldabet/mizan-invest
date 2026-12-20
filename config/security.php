<?php

return [
    'allow_registration' => env('ALLOW_REGISTRATION', env('APP_ENV', 'production') !== 'production'),
];
