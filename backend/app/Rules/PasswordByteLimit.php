<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordByteLimit implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('Choose a password of at most 72 bytes without null characters.');
        }
    }

    public static function rules(): array
    {
        return ['bail', 'required', 'string', 'min:15', 'confirmed', new self];
    }
}
