<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Evaluates password strength and provides detailed feedback.
 */
class StrengthChecker
{
    public const STRENGTH_VERY_WEAK = 'very_weak';
    public const STRENGTH_WEAK = 'weak';
    public const STRENGTH_FAIR = 'fair';
    public const STRENGTH_STRONG = 'strong';
    public const STRENGTH_VERY_STRONG = 'very_strong';

    public function check(string $password): StrengthResult
    {
        $length = mb_strlen($password);
        $hasLower = (bool) preg_match('/[a-z]/', $password);
        $hasUpper = (bool) preg_match('/[A-Z]/', $password);
        $hasDigit = (bool) preg_match('/\d/', $password);
        $hasSymbol = (bool) preg_match('/[^a-zA-Z\d]/', $password);

        $score = $this->calculateScore($length, $hasLower, $hasUpper, $hasDigit, $hasSymbol, $password);
        $strength = $this->scoreToStrength($score);
        $entropy = $this->calculateEntropy($password);
        $feedback = $this->generateFeedback($length, $hasLower, $hasUpper, $hasDigit, $hasSymbol, $password);

        return new StrengthResult(
            score: $score,
            strength: $strength,
            entropy: $entropy,
            feedback: $feedback,
        );
    }

    public function meetsPolicy(string $password, array $policy): bool
    {
        $minLength = $policy['minLength'] ?? 8;
        $requireLowercase = $policy['requireLowercase'] ?? true;
        $requireUppercase = $policy['requireUppercase'] ?? true;
        $requireDigits = $policy['requireDigits'] ?? true;
        $requireSymbols = $policy['requireSymbols'] ?? false;
        $minStrength = $policy['minStrength'] ?? self::STRENGTH_FAIR;

        if (mb_strlen($password) < $minLength) {
            return false;
        }
        if ($requireLowercase && !preg_match('/[a-z]/', $password)) {
            return false;
        }
        if ($requireUppercase && !preg_match('/[A-Z]/', $password)) {
            return false;
        }
        if ($requireDigits && !preg_match('/\d/', $password)) {
            return false;
        }
        if ($requireSymbols && !preg_match('/[^a-zA-Z\d]/', $password)) {
            return false;
        }

        $result = $this->check($password);
        $strengthOrder = [
            self::STRENGTH_VERY_WEAK => 0,
            self::STRENGTH_WEAK => 1,
            self::STRENGTH_FAIR => 2,
            self::STRENGTH_STRONG => 3,
            self::STRENGTH_VERY_STRONG => 4,
        ];

        return ($strengthOrder[$result->strength] ?? 0) >= ($strengthOrder[$minStrength] ?? 0);
    }

    private function calculateScore(
        int $length,
        bool $hasLower,
        bool $hasUpper,
        bool $hasDigit,
        bool $hasSymbol,
        string $password,
    ): int {
        $score = 0;

        // Length scoring
        if ($length >= 8) {
            $score += 1;
        }
        if ($length >= 12) {
            $score += 1;
        }
        if ($length >= 16) {
            $score += 1;
        }
        if ($length >= 20) {
            $score += 1;
        }

        // Character variety
        $varietyCount = (int) $hasLower + (int) $hasUpper + (int) $hasDigit + (int) $hasSymbol;
        $score += $varietyCount;

        // Penalize repeating characters
        if ($this->hasExcessiveRepeats($password)) {
            $score -= 1;
        }

        // Penalize sequential characters
        if ($this->hasSequentialChars($password)) {
            $score -= 1;
        }

        // Penalize common patterns
        if ($this->hasCommonPatterns($password)) {
            $score -= 2;
        }

        return max(0, min(10, $score));
    }

    private function scoreToStrength(int $score): string
    {
        return match (true) {
            $score <= 2 => self::STRENGTH_VERY_WEAK,
            $score <= 4 => self::STRENGTH_WEAK,
            $score <= 6 => self::STRENGTH_FAIR,
            $score <= 8 => self::STRENGTH_STRONG,
            default => self::STRENGTH_VERY_STRONG,
        };
    }

    public function calculateEntropy(string $password): float
    {
        $length = mb_strlen($password);
        if ($length === 0) {
            return 0.0;
        }

        $poolSize = 0;
        if (preg_match('/[a-z]/', $password)) {
            $poolSize += 26;
        }
        if (preg_match('/[A-Z]/', $password)) {
            $poolSize += 26;
        }
        if (preg_match('/\d/', $password)) {
            $poolSize += 10;
        }
        if (preg_match('/[^a-zA-Z\d]/', $password)) {
            $poolSize += 32;
        }

        if ($poolSize === 0) {
            return 0.0;
        }

        return round($length * log($poolSize, 2), 2);
    }

    private function generateFeedback(
        int $length,
        bool $hasLower,
        bool $hasUpper,
        bool $hasDigit,
        bool $hasSymbol,
        string $password,
    ): array {
        $feedback = [];

        if ($length < 8) {
            $feedback[] = 'Password is too short. Use at least 8 characters.';
        }
        if (!$hasLower) {
            $feedback[] = 'Add lowercase letters for better security.';
        }
        if (!$hasUpper) {
            $feedback[] = 'Add uppercase letters for better security.';
        }
        if (!$hasDigit) {
            $feedback[] = 'Add numbers for better security.';
        }
        if (!$hasSymbol) {
            $feedback[] = 'Add special characters for better security.';
        }
        if ($this->hasExcessiveRepeats($password)) {
            $feedback[] = 'Avoid repeating characters.';
        }
        if ($this->hasSequentialChars($password)) {
            $feedback[] = 'Avoid sequential characters like "abc" or "123".';
        }
        if ($this->hasCommonPatterns($password)) {
            $feedback[] = 'Avoid common patterns like "password" or "qwerty".';
        }

        return $feedback;
    }

    private function hasExcessiveRepeats(string $password): bool
    {
        return (bool) preg_match('/(.)\1{2,}/', $password);
    }

    public function hasSequentialChars(string $password): bool
    {
        $lower = strtolower($password);
        $len = strlen($lower);

        for ($i = 0; $i < $len - 2; $i++) {
            $c1 = ord($lower[$i]);
            $c2 = ord($lower[$i + 1]);
            $c3 = ord($lower[$i + 2]);

            if ($c2 === $c1 + 1 && $c3 === $c2 + 1) {
                return true;
            }
            if ($c2 === $c1 - 1 && $c3 === $c2 - 1) {
                return true;
            }
        }

        return false;
    }

    private function hasCommonPatterns(string $password): bool
    {
        $commonPatterns = [
            'password', 'qwerty', 'letmein', 'welcome',
            'monkey', 'dragon', 'master', 'login',
            'abc123', '123456', '111111', 'admin',
        ];

        $lower = strtolower($password);
        foreach ($commonPatterns as $pattern) {
            if (str_contains($lower, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
