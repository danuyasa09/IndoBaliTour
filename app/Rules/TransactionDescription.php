<?php

namespace App\Rules;

use App\Support\TransactionDescription as Description;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TransactionDescription implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $html = Description::sanitize((string) $value);
        if (Description::plain($html) === '' && !preg_match('~<img\b[^>]*\bsrc=~i', $html)) {
            $fail('Deskripsi wajib berisi teks, tautan, atau gambar.');
        }
    }
}
