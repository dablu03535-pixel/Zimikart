<?php

declare(strict_types=1);

namespace Zimikart\Http;

use RuntimeException;

final class RegistrationRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    public static function check(): array
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException('Client IP address is unavailable.');
        }

        $directory = dirname(__DIR__, 2) . '/storage/rate-limits';

        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Rate limiter storage is unavailable.');
        }

        $filename = hash('sha256', $ip) . '.json';
        $path = $directory . '/' . $filename;

        $handle = fopen($path, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Rate limiter file could not be opened.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Rate limiter lock could not be acquired.');
            }

            $contents = stream_get_contents($handle);

            if ($contents === false) {
                throw new RuntimeException('Rate limiter data could not be read.');
            }

            $timestamps = [];

            if ($contents !== '') {
                $decoded = json_decode($contents, true);

                if (!is_array($decoded) || !array_is_list($decoded)) {
                    throw new RuntimeException('Rate limiter data is invalid.');
                }

                foreach ($decoded as $timestamp) {
                    if (!is_int($timestamp) || $timestamp < 0) {
                        throw new RuntimeException('Rate limiter data is invalid.');
                    }

                    $timestamps[] = $timestamp;
                }
            }

            $now = time();
            $cutoff = $now - self::WINDOW_SECONDS;

            $timestamps = array_values(array_filter(
                $timestamps,
                static fn (int $timestamp): bool => $timestamp > $cutoff
            ));

            if (count($timestamps) >= self::MAX_ATTEMPTS) {
                $retryAfter = max(
                    1,
                    $timestamps[0] + self::WINDOW_SECONDS - $now
                );

                return [
                    'allowed' => false,
                    'retry_after' => $retryAfter,
                ];
            }

            $timestamps[] = $now;

            $json = json_encode($timestamps, JSON_THROW_ON_ERROR);

            rewind($handle);

            if (!ftruncate($handle, 0) || fwrite($handle, $json) !== strlen($json)) {
                throw new RuntimeException('Rate limiter data could not be saved.');
            }

            if (!fflush($handle)) {
                throw new RuntimeException('Rate limiter data could not be flushed.');
            }

            return [
                'allowed' => true,
                'retry_after' => 0,
            ];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
