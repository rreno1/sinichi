<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected static function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:15', 'confirmed', self::passwordByteLimit()];
    }

    protected static function passwordByteLimit(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('Choose a password of at most 72 bytes without null characters.');
            }
        };
    }
}
