<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class StrongPassword implements ValidationRule
{
    /**
     * Validate the password against all eStaff security complexity rules
     * and return specific missing requirement reminders on failure.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;
        $missing = [];

        if (mb_strlen($password) < 8) {
            $missing[] = __('sekurang-kurangnya 8 aksara');
        }

        if (! preg_match('/[A-Z]/', $password)) {
            $missing[] = __('sekurang-kurangnya satu huruf besar (A-Z)');
        }

        if (! preg_match('/[a-z]/', $password)) {
            $missing[] = __('sekurang-kurangnya satu huruf kecil (a-z)');
        }

        if (! preg_match('/[0-9]/', $password)) {
            $missing[] = __('sekurang-kurangnya satu nombor (0-9)');
        }

        if (! preg_match('/[^A-Za-z0-9]/', $password)) {
            $missing[] = __('sekurang-kurangnya satu aksara khas (!@#$%^&*)');
        }

        if ($missing !== []) {
            $fail(__('Kata laluan anda tidak memenuhi keperluan keselamatan. Sila pastikan ia mengandungi: :requirements.', [
                'requirements' => implode(', ', $missing),
            ]));
        }
    }
}
