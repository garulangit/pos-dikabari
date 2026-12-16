<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class AccountPassword implements ValidationRule
{
    public const HINT = 'Minimal 10 karakter dengan huruf dan angka, maksimal 72 byte.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Bcrypt hanya memproses 72 byte pertama, termasuk untuk teks multibita.
        if (! is_string($value) || mb_strlen($value) < 10 || strlen($value) > 72
            || str_contains($value, "\0") || ! preg_match('/\p{L}/u', $value) || ! preg_match('/[0-9]/', $value)) {
            $fail(self::HINT);
        }
    }
}
