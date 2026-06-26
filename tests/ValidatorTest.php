<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\Validator;
use PasswordGenerator\ValidationResult;

class ValidatorTest extends TestCase
{
    public function testAddAndRemoveRule(): void
    {
        $validator = new Validator();
        $validator->addRule('test', fn(string $p) => true);
        $this->assertContains('test', $validator->getRuleNames());

        $validator->removeRule('test');
        $this->assertNotContains('test', $validator->getRuleNames());
    }

    public function testValidateWithNoRulesAlwaysPasses(): void
    {
        $validator = new Validator();
        $result = $validator->validate('anything');
        $this->assertTrue($result->isValid);
        $this->assertEmpty($result->errors);
    }

    public function testValidateWithPassingRule(): void
    {
        $validator = new Validator();
        $validator->addRule('always_pass', fn(string $p) => true);
        $result = $validator->validate('test');
        $this->assertTrue($result->isValid);
    }

    public function testValidateWithFailingRuleReturningString(): void
    {
        $validator = new Validator();
        $validator->addRule('custom', fn(string $p) => 'Custom error message');
        $result = $validator->validate('test');
        $this->assertFalse($result->isValid);
        $this->assertSame('Custom error message', $result->errors['custom']);
    }

    public function testValidateWithFailingRuleReturningFalse(): void
    {
        $validator = new Validator();
        $validator->addRule('fails', fn(string $p) => false);
        $result = $validator->validate('test');
        $this->assertFalse($result->isValid);
        $this->assertStringContainsString("'fails' failed", $result->errors['fails']);
    }

    public function testWithDefaultRulesPassesGoodPassword(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('SecureP@ss1');
        $this->assertTrue($result->isValid);
    }

    public function testWithDefaultRulesFailsShortPassword(): void
    {
        $validator = Validator::withDefaultRules(10);
        $result = $validator->validate('Ab1!');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('minLength'));
    }

    public function testWithDefaultRulesFailsMissingLowercase(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('ABCDEFGH1!');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('hasLowercase'));
    }

    public function testWithDefaultRulesFailsMissingUppercase(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('abcdefgh1!');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('hasUppercase'));
    }

    public function testWithDefaultRulesFailsMissingDigit(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('Abcdefgh!@');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('hasDigit'));
    }

    public function testWithDefaultRulesFailsMissingSymbol(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('Abcdefgh12');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('hasSymbol'));
    }

    public function testWithDefaultRulesFailsWhitespace(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('Abcde fgh1!');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('noWhitespace'));
    }

    public function testWithStrictRulesPassesGoodPassword(): void
    {
        $validator = Validator::withStrictRules();
        $result = $validator->validate('X#9mK!pL2vR@');
        $this->assertTrue($result->isValid);
    }

    public function testWithStrictRulesFailsRepeats(): void
    {
        $validator = Validator::withStrictRules();
        $result = $validator->validate('Abcaaagh12!@');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('noRepeats'));
    }

    public function testWithStrictRulesFailsSequential(): void
    {
        $validator = Validator::withStrictRules();
        $result = $validator->validate('Xabcgh12!@Mq');
        $this->assertFalse($result->isValid);
        $this->assertTrue($result->hasError('noSequential'));
    }

    public function testGetRuleNames(): void
    {
        $validator = Validator::withDefaultRules();
        $names = $validator->getRuleNames();
        $this->assertContains('minLength', $names);
        $this->assertContains('hasLowercase', $names);
        $this->assertContains('hasUppercase', $names);
        $this->assertContains('hasDigit', $names);
        $this->assertContains('hasSymbol', $names);
        $this->assertContains('noWhitespace', $names);
    }

    public function testMultipleFailures(): void
    {
        $validator = Validator::withDefaultRules();
        $result = $validator->validate('ab');
        $this->assertFalse($result->isValid);
        $this->assertGreaterThan(1, count($result->errors));
    }
}
