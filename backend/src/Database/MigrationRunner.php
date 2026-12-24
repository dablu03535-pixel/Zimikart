<?php

declare(strict_types=1);

namespace Zimikart\Database;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function run(string $directory): array
    {
        if (!is_dir($directory) || !is_readable($directory)) {
            throw new RuntimeException('Migration directory is unavailable.');
        }

        $lock = $this->pdo->query(
            "SELECT GET_LOCK('zimikart_migrations', 10)"
        )->fetchColumn();

        if ((string) $lock !== '1') {
            throw new RuntimeException('Could not acquire migration lock.');
        }

        $applied = [];

        try {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS schema_migrations (
                    migration VARCHAR(190) NOT NULL PRIMARY KEY,
                    checksum CHAR(64) NOT NULL,
                    executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $files = glob(rtrim($directory, '/') . '/*.sql') ?: [];
            sort($files, SORT_STRING);

            foreach ($files as $file) {
                $name = basename($file);

                if (!preg_match('/^[0-9]{14}_[a-z0-9_]+\.sql$/', $name)) {
                    throw new RuntimeException('Invalid migration filename: ' . $name);
                }

                $sql = file_get_contents($file);

                if ($sql === false || trim($sql) === '') {
                    throw new RuntimeException('Migration file is empty or unreadable: ' . $name);
                }

                $checksum = hash('sha256', $sql);

                $check = $this->pdo->prepare(
                    'SELECT checksum FROM schema_migrations WHERE migration = :migration'
                );
                $check->execute(['migration' => $name]);
                $existing = $check->fetchColumn();

                if ($existing !== false) {
                    if (!hash_equals((string) $existing, $checksum)) {
                        throw new RuntimeException(
                            'Applied migration was modified: ' . $name
                        );
                    }

                    continue;
                }

                $statements = $this->splitStatements($sql);

                if ($statements === []) {
                    throw new RuntimeException('Migration contains no SQL statements: ' . $name);
                }

                foreach ($statements as $statement) {
                    $this->pdo->exec($statement);
                }

                $insert = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (migration, checksum)
                     VALUES (:migration, :checksum)'
                );

                $insert->execute([
                    'migration' => $name,
                    'checksum' => $checksum,
                ]);

                $applied[] = $name;
            }
        } finally {
            $this->pdo->query(
                "SELECT RELEASE_LOCK('zimikart_migrations')"
            );
        }

        return $applied;
    }

    private function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($quote !== null) {
                $buffer .= $char;

                if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                    $buffer .= $sql[++$i];
                    continue;
                }

                if ($char === $quote) {
                    if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                        $buffer .= $sql[++$i];
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $buffer .= $char;
                continue;
            }

            if ($char === ';') {
                if (trim($buffer) !== '') {
                    $statements[] = trim($buffer);
                }

                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        if ($quote !== null) {
            throw new RuntimeException('Unclosed quote in migration SQL.');
        }

        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }

        return $statements;
    }
}
