<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Validates passwords against configurable rules.
 */
class Validator
{
    /** @var array<string, callable> */
    private array $rules = [];

    public function addRule(string $name, callable $rule): void
    {
        $this->rules[$name] = $rule;
    }

    public function removeRule(string $name): void
    {
        unset($this->rules[$name]);
    }

    public function getRuleNames(): array
    {
        return array_keys($this->rules);
    }

    public function validate(string $password): ValidationResult
    {
        $errors = [];

        foreach ($this->rules as $name => $rule) {
            $result = $rule($password);
            if ($result !== true) {
                $errors[$name] = is_string($result) ? $result : "Validation rule '{$name}' failed";
            }
        }

        return new ValidationResult(
            isValid: empty($errors),
            errors: $errors,
        );
    }

    public static function withDefaultRules(int $minLength = 8): self
    {
        $validator = new self();

        $validator->addRule('minLength', function (string $password) use ($minLength): bool|string {
            return mb_strlen($password) >= $minLength
                ? true
                : "Password must be at least {$minLength} characters";
        });

        $validator->addRule('hasLowercase', function (string $password): bool|string {
            return preg_match('/[a-z]/', $password)
                ? true
                : 'Password must contain at least one lowercase letter';
        });

        $validator->addRule('hasUppercase', function (string $password): bool|string {
            return preg_match('/[A-Z]/', $password)
                ? true
                : 'Password must contain at least one uppercase letter';
        });

        $validator->addRule('hasDigit', function (string $password): bool|string {
            return preg_match('/\d/', $password)
                ? true
                : 'Password must contain at least one digit';
        });

        $validator->addRule('hasSymbol', function (string $password): bool|string {
            return preg_match('/[^a-zA-Z\d]/', $password)
                ? true
                : 'Password must contain at least one special character';
        });

        $validator->addRule('noWhitespace', function (string $password): bool|string {
            return !preg_match('/\s/', $password)
                ? true
                : 'Password must not contain whitespace';
        });

        return $validator;
    }

    public static function withStrictRules(): self
    {
        $validator = self::withDefaultRules(12);

        $validator->addRule('noRepeats', function (string $password): bool|string {
            return !preg_match('/(.)\1{2,}/', $password)
                ? true
                : 'Password must not contain three or more repeating characters';
        });

        $validator->addRule('noSequential', function (string $password): bool|string {
            $checker = new StrengthChecker();
            return !$checker->hasSequentialChars($password)
                ? true
                : 'Password must not contain sequential characters';
        });

        return $validator;
    }
}
