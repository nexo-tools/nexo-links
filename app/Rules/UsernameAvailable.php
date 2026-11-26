<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The handle is free: no other page uses it, and no other page is still
 * redirecting from it (Page::handleIsTaken). `$except` is the page asking,
 * which may take back a handle it left behind.
 */
class UsernameAvailable implements ValidationRule
{
    public function __construct(private readonly ?Page $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && Page::handleIsTaken($value, $this->except)) {
            $fail('The :attribute has already been taken.')->translate();
        }
    }
}
