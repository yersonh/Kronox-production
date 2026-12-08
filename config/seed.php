<?php

// Se lee por config() porque env() devuelve null si la configuración está en caché
return [
    'password' => env('SEED_PASSWORD'),
];
