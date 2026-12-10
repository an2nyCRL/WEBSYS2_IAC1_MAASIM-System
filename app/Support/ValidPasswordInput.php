<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPasswordInput implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be text.');

            return;
        }

        if (str_contains($value, "\0")) {
            $fail('The :attribute contains an unsupported character.');
        }

        if (config('hashing.driver', 'bcrypt') === 'bcrypt' && strlen($value) > 72) {
            $fail('The :attribute is too long. Use up to 72 bytes; accented letters and emoji may use more than one byte.');
        }
    }
}
