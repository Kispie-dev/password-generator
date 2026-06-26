<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\Generator;
use PasswordGenerator\Config;

class GeneratorTest extends TestCase
{
    public function testGenerateReturnsStringOfConfiguredLength(): void
    {
        $config = new Config(length: 20);
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(20, strlen($password));
    }

    public function testGenerateDefaultConfig(): void
    {
        $generator = new Generator();
        $password = $generator->generate();

        $this->assertSame(16, strlen($password));
    }

    public function testGetConfig(): void
    {
        $config = new Config(length: 10);
        $generator = new Generator($config);
        $this->assertSame($config, $generator->getConfig());
    }

    public function testSetConfig(): void
    {
        $generator = new Generator();
        $newConfig = new Config(length: 24);
        $generator->setConfig($newConfig);

        $this->assertSame($newConfig, $generator->getConfig());
        $this->assertSame(24, strlen($generator->generate()));
    }

    public function testGenerateWithMinimumCharacterRequirements(): void
    {
        $config = new Config(
            length: 16,
            minLowercase: 2,
            minUppercase: 2,
            minDigits: 2,
            minSymbols: 2,
        );
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(16, strlen($password));
        $this->assertMatchesRegularExpression('/[a-z].*[a-z]/', $password);
        $this->assertMatchesRegularExpression('/[A-Z].*[A-Z]/', $password);
        $this->assertMatchesRegularExpression('/\d.*\d/', $password);
    }

    public function testGenerateMultiple(): void
    {
        $generator = new Generator(new Config(length: 8));
        $passwords = $generator->generateMultiple(5);

        $this->assertCount(5, $passwords);
        foreach ($passwords as $password) {
            $this->assertSame(8, strlen($password));
        }
    }

    public function testGenerateMultipleUniqueness(): void
    {
        $generator = new Generator(new Config(length: 20));
        $passwords = $generator->generateMultiple(10);

        $this->assertCount(10, array_unique($passwords));
    }

    public function testGenerateMultipleThrowsForZeroCount(): void
    {
        $generator = new Generator();
        $this->expectException(\InvalidArgumentException::class);
        $generator->generateMultiple(0);
    }

    public function testGenerateMultipleThrowsForNegativeCount(): void
    {
        $generator = new Generator();
        $this->expectException(\InvalidArgumentException::class);
        $generator->generateMultiple(-1);
    }

    public function testGenerateFromPresetPin(): void
    {
        $generator = new Generator();
        $pin = $generator->generateFromPreset('pin');

        $this->assertSame(6, strlen($pin));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $pin);
    }

    public function testGenerateFromPresetSimple(): void
    {
        $generator = new Generator();
        $password = $generator->generateFromPreset('simple');

        $this->assertSame(8, strlen($password));
        $this->assertMatchesRegularExpression('/^[a-z0-9]+$/', $password);
    }

    public function testGenerateFromPresetMedium(): void
    {
        $generator = new Generator();
        $password = $generator->generateFromPreset('medium');

        $this->assertSame(12, strlen($password));
    }

    public function testGenerateFromPresetStrong(): void
    {
        $generator = new Generator();
        $password = $generator->generateFromPreset('strong');

        $this->assertSame(16, strlen($password));
    }

    public function testGenerateFromPresetParanoid(): void
    {
        $generator = new Generator();
        $password = $generator->generateFromPreset('paranoid');

        $this->assertSame(32, strlen($password));
    }

    public function testGenerateFromPresetUnknownThrows(): void
    {
        $generator = new Generator();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown preset: nonexistent');
        $generator->generateFromPreset('nonexistent');
    }

    public function testGenerateFromPresetDoesNotAlterOriginalConfig(): void
    {
        $config = new Config(length: 20);
        $generator = new Generator($config);

        $generator->generateFromPreset('pin');

        $this->assertSame(20, $generator->getConfig()->getLength());
    }

    public function testGenerateWithExcludedCharacters(): void
    {
        $config = new Config(
            length: 100,
            includeLowercase: true,
            includeUppercase: false,
            includeDigits: false,
            includeSymbols: false,
            excludeCharacters: 'aeiou',
        );
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(100, strlen($password));
        $this->assertStringNotContainsString('a', $password);
        $this->assertStringNotContainsString('e', $password);
        $this->assertStringNotContainsString('i', $password);
        $this->assertStringNotContainsString('o', $password);
        $this->assertStringNotContainsString('u', $password);
    }

    public function testGenerateWithMinRequirementsAndExclusions(): void
    {
        $config = new Config(
            length: 16,
            minLowercase: 1,
            minUppercase: 1,
            minDigits: 1,
            minSymbols: 1,
            excludeCharacters: 'aA0!',
        );
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(16, strlen($password));
        $this->assertStringNotContainsString('a', $password);
        $this->assertStringNotContainsString('A', $password);
        $this->assertStringNotContainsString('0', $password);
        // '!' is excluded from generation pool
    }

    public function testGenerateDigitsOnly(): void
    {
        $config = new Config(
            length: 10,
            includeLowercase: false,
            includeUppercase: false,
            includeDigits: true,
            includeSymbols: false,
        );
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(10, strlen($password));
        $this->assertMatchesRegularExpression('/^\d{10}$/', $password);
    }

    public function testGenerateCustomCharacters(): void
    {
        $config = new Config(
            length: 8,
            includeLowercase: false,
            includeUppercase: false,
            includeDigits: false,
            includeSymbols: false,
            customCharacters: 'XY',
        );
        $generator = new Generator($config);
        $password = $generator->generate();

        $this->assertSame(8, strlen($password));
        $this->assertMatchesRegularExpression('/^[XY]{8}$/', $password);
    }
}
