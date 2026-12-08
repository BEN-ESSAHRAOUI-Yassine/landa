<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    /**
     * Get the validation rules used to validate new passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    public static function password(): array
    {
        return ['required', 'string', Password::default(), 'confirmed'];
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    public static function current(): array
    {
        return ['required', 'string', 'current_password'];
    }
}
