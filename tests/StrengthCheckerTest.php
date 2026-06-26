<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\StrengthChecker;
use PasswordGenerator\StrengthResult;

class StrengthCheckerTest extends TestCase
{
    private StrengthChecker $checker;

    protected function setUp(): void
    {
        $this->checker = new StrengthChecker();
    }

    public function testCheckReturnsStrengthResult(): void
    {
        $result = $this->checker->check('Test123!@#');
        $this->assertInstanceOf(StrengthResult::class, $result);
    }

    public function testVeryWeakPassword(): void
    {
        $result = $this->checker->check('abc');
        $this->assertSame(StrengthChecker::STRENGTH_VERY_WEAK, $result->strength);
    }

    public function testWeakPasswordShortMixedCase(): void
    {
        $result = $this->checker->check('Abcdefg1');
        $this->assertSame(StrengthChecker::STRENGTH_WEAK, $result->strength);
    }

    public function testStrongPasswordWithAllCharTypes(): void
    {
        $result = $this->checker->check('X#9mK!pL2vR@wZ7q');
        $this->assertContains($result->strength, [
            StrengthChecker::STRENGTH_STRONG,
            StrengthChecker::STRENGTH_VERY_STRONG,
        ]);
    }

    public function testVeryStrongLongPassword(): void
    {
        $result = $this->checker->check('X#9mK!pL2vR@wZ7qA$5nB&8jC');
        $this->assertContains($result->strength, [
            StrengthChecker::STRENGTH_STRONG,
            StrengthChecker::STRENGTH_VERY_STRONG,
        ]);
    }

    public function testScoreIsWithinBounds(): void
    {
        $result = $this->checker->check('test');
        $this->assertGreaterThanOrEqual(0, $result->score);
        $this->assertLessThanOrEqual(10, $result->score);
    }

    public function testEntropyIsPositiveForNonEmpty(): void
    {
        $result = $this->checker->check('password');
        $this->assertGreaterThan(0.0, $result->entropy);
    }

    public function testEntropyIsZeroForEmpty(): void
    {
        $entropy = $this->checker->calculateEntropy('');
        $this->assertSame(0.0, $entropy);
    }

    public function testEntropyIncreasesWithPoolSize(): void
    {
        $entropyLower = $this->checker->calculateEntropy('abcdefgh');
        $entropyMixed = $this->checker->calculateEntropy('aBcDeFgH');
        $this->assertGreaterThan($entropyLower, $entropyMixed);
    }

    public function testEntropyWithDigitsOnly(): void
    {
        $entropy = $this->checker->calculateEntropy('12345678');
        $this->assertGreaterThan(0.0, $entropy);
        $expectedBits = 8 * log(10, 2);
        $this->assertEqualsWithDelta($expectedBits, $entropy, 0.01);
    }

    public function testEntropyWithSymbolsOnly(): void
    {
        $entropy = $this->checker->calculateEntropy('!@#$%^&*');
        $this->assertGreaterThan(0.0, $entropy);
    }

    public function testFeedbackForShortPassword(): void
    {
        $result = $this->checker->check('Ab1');
        $this->assertContains('Password is too short. Use at least 8 characters.', $result->feedback);
    }

    public function testFeedbackForMissingLowercase(): void
    {
        $result = $this->checker->check('ABCDEFGH123');
        $this->assertContains('Add lowercase letters for better security.', $result->feedback);
    }

    public function testFeedbackForMissingUppercase(): void
    {
        $result = $this->checker->check('abcdefgh123');
        $this->assertContains('Add uppercase letters for better security.', $result->feedback);
    }

    public function testFeedbackForMissingDigits(): void
    {
        $result = $this->checker->check('abcdefghIJK');
        $this->assertContains('Add numbers for better security.', $result->feedback);
    }

    public function testFeedbackForMissingSymbols(): void
    {
        $result = $this->checker->check('Abcdefgh123');
        $this->assertContains('Add special characters for better security.', $result->feedback);
    }

    public function testFeedbackForRepeatingCharacters(): void
    {
        $result = $this->checker->check('aaaaAAAA1111!!!!');
        $this->assertContains('Avoid repeating characters.', $result->feedback);
    }

    public function testFeedbackForSequentialCharacters(): void
    {
        $result = $this->checker->check('abcXYZ123!@#');
        $this->assertContains('Avoid sequential characters like "abc" or "123".', $result->feedback);
    }

    public function testFeedbackForCommonPatterns(): void
    {
        $result = $this->checker->check('mypassword123');
        $this->assertContains('Avoid common patterns like "password" or "qwerty".', $result->feedback);
    }

    public function testHasSequentialCharsAscending(): void
    {
        $this->assertTrue($this->checker->hasSequentialChars('xyzabc'));
    }

    public function testHasSequentialCharsDescending(): void
    {
        $this->assertTrue($this->checker->hasSequentialChars('xycba'));
    }

    public function testNoSequentialChars(): void
    {
        $this->assertFalse($this->checker->hasSequentialChars('xmfpqz'));
    }

    public function testHasSequentialCharsWithDigits(): void
    {
        $this->assertTrue($this->checker->hasSequentialChars('a123b'));
    }

    public function testMeetsPolicyWithGoodPassword(): void
    {
        $policy = [
            'minLength' => 8,
            'requireLowercase' => true,
            'requireUppercase' => true,
            'requireDigits' => true,
            'requireSymbols' => false,
            'minStrength' => StrengthChecker::STRENGTH_FAIR,
        ];
        $this->assertTrue($this->checker->meetsPolicy('X9mK2vRwZ7qp', $policy));
    }

    public function testMeetsPolicyFailsForShortPassword(): void
    {
        $policy = ['minLength' => 12];
        $this->assertFalse($this->checker->meetsPolicy('Ab1!', $policy));
    }

    public function testMeetsPolicyFailsMissingLowercase(): void
    {
        $policy = ['requireLowercase' => true];
        $this->assertFalse($this->checker->meetsPolicy('ABCDEFGH123!', $policy));
    }

    public function testMeetsPolicyFailsMissingUppercase(): void
    {
        $policy = ['requireUppercase' => true];
        $this->assertFalse($this->checker->meetsPolicy('abcdefgh123!', $policy));
    }

    public function testMeetsPolicyFailsMissingDigits(): void
    {
        $policy = ['requireDigits' => true];
        $this->assertFalse($this->checker->meetsPolicy('abcDefGh!@#$', $policy));
    }

    public function testMeetsPolicyFailsMissingSymbols(): void
    {
        $policy = ['requireSymbols' => true];
        $this->assertFalse($this->checker->meetsPolicy('abcDefGh1234', $policy));
    }

    public function testMeetsPolicyFailsMinStrength(): void
    {
        $policy = ['minStrength' => StrengthChecker::STRENGTH_VERY_STRONG];
        $this->assertFalse($this->checker->meetsPolicy('abc', $policy));
    }

    public function testCommonPatternsDetectsQwerty(): void
    {
        $result = $this->checker->check('qwertyUser1!');
        $this->assertContains('Avoid common patterns like "password" or "qwerty".', $result->feedback);
    }

    public function testCommonPatternsDetectsAdmin(): void
    {
        $result = $this->checker->check('adminUser1!X');
        $this->assertContains('Avoid common patterns like "password" or "qwerty".', $result->feedback);
    }

    public function testNoFeedbackForStrongPassword(): void
    {
        $result = $this->checker->check('X#9mK!pL2vR@wZ7q');
        $this->assertEmpty($result->feedback);
    }
}
