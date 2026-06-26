<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Immutable value object holding the result of password validation.
 */
class ValidationResult
{
    public readonly bool $isValid;
    public readonly array $errors;

    public function __construct(bool $isValid, array $errors = [])
    {
        $this->isValid = $isValid;
        $this->errors = $errors;
    }

    public function getErrorMessages(): array
    {
        return array_values($this->errors);
    }

    public function getFailedRules(): array
    {
        return array_keys($this->errors);
    }

    public function hasError(string $ruleName): bool
    {
        return isset($this->errors[$ruleName]);
    }

    public function toArray(): array
    {
        return [
            'isValid' => $this->isValid,
            'errors' => $this->errors,
        ];
    }
}
