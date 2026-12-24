<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Zimikart\Http\JsonResponse;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($method === 'GET' && $path === '/api/health') {
    require __DIR__ . '/../routes/health.php';
}
if ($path === '/api/auth/register') {
    require __DIR__ . '/../routes/register.php';
}


JsonResponse::send([
    'success' => false,
    'message' => 'API endpoint not found.',
], 404);
