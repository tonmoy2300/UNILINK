<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class UniversityEmail implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = is_string($value) ? $value : '';

        if (! self::passes($email)) {
            $fail('The :attribute must be a bubt.edu.bd or gmail.com email address.');
        }
    }

    /**
     * Determine whether the given email address belongs to an allowed
     * university/Google domain. Shared by the validation rule above and
     * by any controller that needs to run the same check outside of a
     * validation pipeline (e.g. GoogleController).
     */
    public static function passes(string $email): bool
    {
        $email = strtolower(trim($email));

        return str_ends_with($email, '@bubt.edu.bd') || str_ends_with($email, '@gmail.com');
    }
}
