<?php

declare(strict_types=1);

use Zimikart\Http\JsonResponse;
use Zimikart\Http\RegistrationRateLimiter;
use Zimikart\Services\RegistrationService;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');

    JsonResponse::send([
        'success' => false,
        'message' => 'Method not allowed.',
    ], 405);
}

try {
    $limit = RegistrationRateLimiter::check();

    if (!$limit['allowed']) {
        header('Retry-After: ' . $limit['retry_after']);

        JsonResponse::send([
            'success' => false,
            'message' => 'Too many registration attempts. Please try again later.',
        ], 429);
    }
} catch (Throwable $exception) {
    error_log('Registration rate limiter failed: ' . $exception->getMessage());

    JsonResponse::send([
        'success' => false,
        'message' => 'Registration is temporarily unavailable.',
    ], 503);
}

$contentType = strtolower(trim(explode(
    ';',
    $_SERVER['CONTENT_TYPE'] ?? ''
)[0]));

if ($contentType !== 'application/json') {
    JsonResponse::send([
        'success' => false,
        'message' => 'Content-Type must be application/json.',
    ], 415);
}

$rawBody = file_get_contents('php://input');

if ($rawBody === false || strlen($rawBody) > 16384) {
    JsonResponse::send([
        'success' => false,
        'message' => 'Invalid or oversized request.',
    ], 413);
}

try {
    $input = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    JsonResponse::send([
        'success' => false,
        'message' => 'Invalid JSON request.',
    ], 400);
}

if (!is_array($input) || array_is_list($input)) {
    JsonResponse::send([
        'success' => false,
        'message' => 'JSON object is required.',
    ], 400);
}

try {
    $service = new RegistrationService();
    $result = $service->register($input);

    $status = $result['status'];
    unset($result['status']);

    JsonResponse::send($result, $status);
} catch (Throwable $exception) {
    error_log('Registration request failed: ' . $exception->getMessage());

    JsonResponse::send([
        'success' => false,
        'message' => 'Registration is temporarily unavailable.',
    ], 500);
}
