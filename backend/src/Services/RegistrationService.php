<?php

declare(strict_types=1);

namespace Zimikart\Services;

use PDOException;
use Throwable;
use RuntimeException;
use Zimikart\Database\Database;
use Zimikart\Validation\RegistrationValidator;

final class RegistrationService
{
    public function register(array $input): array
    {
        $validation = RegistrationValidator::validate($input);

        if (!$validation['valid']) {
            return [
                'success' => false,
                'status' => 422,
                'errors' => $validation['errors'],
            ];
        }

        $data = $validation['data'];
        $pdo = Database::connect();

        try {
            $pdo->beginTransaction();

            $user = $pdo->prepare(
                'INSERT INTO users
                    (full_name, email, phone, password_hash)
                 VALUES
                    (:full_name, :email, :phone, :password_hash)'
            );

            $user->execute([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password_hash' => password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                ),
            ]);

            $userId = (int) $pdo->lastInsertId();

            $customer = $pdo->prepare(
                'INSERT INTO customers (user_id, full_name)
                 VALUES (:user_id, :full_name)'
            );

            $customer->execute([
                'user_id' => $userId,
                'full_name' => $data['full_name'],
            ]);

            $role = $pdo->prepare(
                "SELECT id FROM roles WHERE name = 'customer' LIMIT 1"
            );
            $role->execute();

            $roleId = $role->fetchColumn();

            if ($roleId === false) {
                throw new RuntimeException(
                    'Customer role is unavailable.'
                );
            }

            $assignment = $pdo->prepare(
                'INSERT INTO user_roles (user_id, role_id)
                 VALUES (:user_id, :role_id)'
            );

            $assignment->execute([
                'user_id' => $userId,
                'role_id' => (int) $roleId,
            ]);

            $pdo->commit();

            return [
                'success' => true,
                'status' => 201,
                'data' => [
                    'user_id' => $userId,
                    'full_name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'role' => 'customer',
                ],
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (
                $exception instanceof PDOException &&
                ($exception->errorInfo[1] ?? null) === 1062
            ) {
                $databaseMessage = (string) (
                    $exception->errorInfo[2] ?? ''
                );

                if (str_contains($databaseMessage, 'uq_users_email')) {
                    return [
                        'success' => false,
                        'status' => 409,
                        'errors' => [
                            'email' => 'This email address is already registered.',
                        ],
                    ];
                }

                if (str_contains($databaseMessage, 'uq_users_phone')) {
                    return [
                        'success' => false,
                        'status' => 409,
                        'errors' => [
                            'phone' => 'This mobile number is already registered.',
                        ],
                    ];
                }
            }

            throw $exception;
        }
    }
}
