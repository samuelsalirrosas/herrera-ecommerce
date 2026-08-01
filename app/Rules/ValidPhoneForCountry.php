<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

/**
 * Valida el número de celular contra el código de país elegido en el combo
 * (campo hermano, ej. "obPhoneCountryCode" / "regPhoneCountryCode" -- guarda
 * el prefijo de discado, ej. "+51", no un código ISO). Se concatena prefijo +
 * número y se deja que libphonenumber (vía propaganistas/laravel-phone)
 * detecte el país a partir del "+" y aplique el largo/formato real de ESE
 * país, en vez de asumir 9 dígitos fijos como antes.
 */
class ValidPhoneForCountry implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    public function __construct(protected string $countryCodeField) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $countryCode = $this->data[$this->countryCodeField] ?? '';

        try {
            $valid = (new PhoneNumber($countryCode.$value))->isValid();
        } catch (Throwable) {
            $valid = false;
        }

        if (! $valid) {
            $fail('El celular no es válido para el país seleccionado.');
        }
    }
}
