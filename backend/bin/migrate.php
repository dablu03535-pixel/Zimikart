<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

require_once __DIR__ . '/../bootstrap.php';

use Zimikart\Database\Database;
use Zimikart\Database\MigrationRunner;

try {
    $pdo = Database::connect();

    $runner = new MigrationRunner($pdo);

    $applied = $runner->run(__DIR__ . '/../database/migrations');

    if ($applied === []) {
        echo "Migration check complete. No new migrations.\n";
    } else {
        echo "Successfully applied migrations:\n";

        foreach ($applied as $migration) {
            echo "- " . $migration . "\n";
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
