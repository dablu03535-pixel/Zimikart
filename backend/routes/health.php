<?php

declare(strict_types=1);

use Zimikart\Database\Database;
use Zimikart\Http\JsonResponse;

require_once __DIR__ . '/../src/Database/Database.php';

try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1');

    JsonResponse::send([
        'success' => true,
        'message' => 'Zimikart API is running.',
        'data' => [
            'api' => 'Zimikart',
            'version' => '1.0.0',
            'status' => 'healthy',
            'database' => 'connected',
        ],
    ]);
} catch (Throwable $exception) {
    JsonResponse::send([
        'success' => false,
        'message' => 'Service temporarily unavailable.',
        'data' => [
            'status' => 'unhealthy',
            'database' => 'disconnected',
        ],
    ], 503);
}
