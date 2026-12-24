<?php

declare(strict_types=1);

use Zimikart\Config\Env;

return [
    'name' => Env::get('APP_NAME', 'Zimikart API'),
    'environment' => Env::get('APP_ENV', 'production'),
    'debug' => filter_var(
        Env::get('APP_DEBUG', 'false'),
        FILTER_VALIDATE_BOOLEAN
    ),
    'url' => rtrim(Env::get('APP_URL', ''), '/'),
];
