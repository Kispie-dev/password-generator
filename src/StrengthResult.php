<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Immutable value object holding the result of a strength check.
 */
class StrengthResult
{
    public readonly int $score;
    public readonly string $strength;
    public readonly float $entropy;
    public readonly array $feedback;

    public function __construct(
        int $score,
        string $strength,
        float $entropy,
        array $feedback,
    ) {
        $this->score = $score;
        $this->strength = $strength;
        $this->entropy = $entropy;
        $this->feedback = $feedback;
    }

    public function isAcceptable(string $minimumStrength = StrengthChecker::STRENGTH_FAIR): bool
    {
        $order = [
            StrengthChecker::STRENGTH_VERY_WEAK => 0,
            StrengthChecker::STRENGTH_WEAK => 1,
            StrengthChecker::STRENGTH_FAIR => 2,
            StrengthChecker::STRENGTH_STRONG => 3,
            StrengthChecker::STRENGTH_VERY_STRONG => 4,
        ];

        return ($order[$this->strength] ?? 0) >= ($order[$minimumStrength] ?? 0);
    }

    public function toArray(): array
    {
        return [
            'score' => $this->score,
            'strength' => $this->strength,
            'entropy' => $this->entropy,
            'feedback' => $this->feedback,
        ];
    }
}
