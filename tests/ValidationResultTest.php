<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\ValidationResult;

class ValidationResultTest extends TestCase
{
    public function testValidResult(): void
    {
        $result = new ValidationResult(true);
        $this->assertTrue($result->isValid);
        $this->assertEmpty($result->errors);
    }

    public function testInvalidResult(): void
    {
        $result = new ValidationResult(false, [
            'minLength' => 'Too short',
            'hasDigit' => 'No digit',
        ]);
        $this->assertFalse($result->isValid);
        $this->assertCount(2, $result->errors);
    }

    public function testGetErrorMessages(): void
    {
        $result = new ValidationResult(false, [
            'rule1' => 'Error one',
            'rule2' => 'Error two',
        ]);
        $messages = $result->getErrorMessages();
        $this->assertSame(['Error one', 'Error two'], $messages);
    }

    public function testGetFailedRules(): void
    {
        $result = new ValidationResult(false, [
            'minLength' => 'Too short',
            'hasDigit' => 'No digit',
        ]);
        $this->assertSame(['minLength', 'hasDigit'], $result->getFailedRules());
    }

    public function testHasError(): void
    {
        $result = new ValidationResult(false, ['minLength' => 'Too short']);
        $this->assertTrue($result->hasError('minLength'));
        $this->assertFalse($result->hasError('hasDigit'));
    }

    public function testToArray(): void
    {
        $result = new ValidationResult(false, ['rule' => 'Error']);
        $array = $result->toArray();
        $this->assertSame(false, $array['isValid']);
        $this->assertSame(['rule' => 'Error'], $array['errors']);
    }

    public function testValidResultToArray(): void
    {
        $result = new ValidationResult(true, []);
        $array = $result->toArray();
        $this->assertTrue($array['isValid']);
        $this->assertEmpty($array['errors']);
    }
}
