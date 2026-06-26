<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\StrengthResult;
use PasswordGenerator\StrengthChecker;

class StrengthResultTest extends TestCase
{
    public function testProperties(): void
    {
        $result = new StrengthResult(
            score: 7,
            strength: StrengthChecker::STRENGTH_STRONG,
            entropy: 85.5,
            feedback: [],
        );
        $this->assertSame(7, $result->score);
        $this->assertSame(StrengthChecker::STRENGTH_STRONG, $result->strength);
        $this->assertSame(85.5, $result->entropy);
        $this->assertEmpty($result->feedback);
    }

    public function testIsAcceptableWithStrongPassword(): void
    {
        $result = new StrengthResult(
            score: 7,
            strength: StrengthChecker::STRENGTH_STRONG,
            entropy: 85.5,
            feedback: [],
        );
        $this->assertTrue($result->isAcceptable(StrengthChecker::STRENGTH_FAIR));
        $this->assertTrue($result->isAcceptable(StrengthChecker::STRENGTH_STRONG));
        $this->assertFalse($result->isAcceptable(StrengthChecker::STRENGTH_VERY_STRONG));
    }

    public function testIsAcceptableDefault(): void
    {
        $result = new StrengthResult(
            score: 5,
            strength: StrengthChecker::STRENGTH_FAIR,
            entropy: 50.0,
            feedback: ['Some feedback'],
        );
        $this->assertTrue($result->isAcceptable());
    }

    public function testIsAcceptableVeryWeak(): void
    {
        $result = new StrengthResult(
            score: 1,
            strength: StrengthChecker::STRENGTH_VERY_WEAK,
            entropy: 10.0,
            feedback: ['Many issues'],
        );
        $this->assertFalse($result->isAcceptable(StrengthChecker::STRENGTH_FAIR));
        $this->assertTrue($result->isAcceptable(StrengthChecker::STRENGTH_VERY_WEAK));
    }

    public function testToArray(): void
    {
        $result = new StrengthResult(
            score: 5,
            strength: StrengthChecker::STRENGTH_FAIR,
            entropy: 50.0,
            feedback: ['Add symbols'],
        );
        $array = $result->toArray();
        $this->assertSame(5, $array['score']);
        $this->assertSame(StrengthChecker::STRENGTH_FAIR, $array['strength']);
        $this->assertSame(50.0, $array['entropy']);
        $this->assertSame(['Add symbols'], $array['feedback']);
    }

    public function testIsAcceptableWithUnknownStrength(): void
    {
        $result = new StrengthResult(
            score: 0,
            strength: 'unknown',
            entropy: 0.0,
            feedback: [],
        );
        $this->assertTrue($result->isAcceptable('unknown'));
    }
}
