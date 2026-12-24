<?php

declare(strict_types=1);

namespace Zimikart\Validation;

final class RegistrationValidator
{
    public static function validate(array $input): array
    {
        $errors = [];

        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if (
            mb_strlen($fullName) < 2 ||
            mb_strlen($fullName) > 150
        ) {
            $errors['full_name'] =
                'Name must contain between 2 and 150 characters.';
        }

        if (
            strlen($email) > 190 ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $errors['email'] = 'Enter a valid email address.';
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '+91')) {
            $normalizedPhone = '+91' . substr($digits, -10);
        } elseif (strlen($digits) === 10) {
            $normalizedPhone = '+91' . $digits;
        } else {
            $normalizedPhone = '';
        }

        if (
            $normalizedPhone === '' ||
            !preg_match('/^\+91[6-9][0-9]{9}$/', $normalizedPhone)
        ) {
            $errors['phone'] =
                'Enter a valid 10-digit Indian mobile number.';
        }

        if (strlen($password) < 12 || strlen($password) > 72) {
            $errors['password'] =
                'Password must contain between 12 and 72 bytes.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'data' => [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $normalizedPhone,
                'password' => $password,
            ],
        ];
    }
}
