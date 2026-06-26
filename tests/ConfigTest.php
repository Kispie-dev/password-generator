<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\Config;
use PasswordGenerator\CharacterSet;

class ConfigTest extends TestCase
{
    public function testDefaultConfig(): void
    {
        $config = new Config();
        $this->assertSame(16, $config->getLength());
        $this->assertTrue($config->isIncludeLowercase());
        $this->assertTrue($config->isIncludeUppercase());
        $this->assertTrue($config->isIncludeDigits());
        $this->assertTrue($config->isIncludeSymbols());
        $this->assertSame('', $config->getCustomCharacters());
        $this->assertSame('', $config->getExcludeCharacters());
        $this->assertSame(0, $config->getMinLowercase());
        $this->assertSame(0, $config->getMinUppercase());
        $this->assertSame(0, $config->getMinDigits());
        $this->assertSame(0, $config->getMinSymbols());
    }

    public function testCustomConfig(): void
    {
        $config = new Config(
            length: 24,
            includeLowercase: true,
            includeUppercase: false,
            includeDigits: true,
            includeSymbols: false,
            customCharacters: 'XYZ',
            excludeCharacters: 'l1O0',
            minLowercase: 2,
            minUppercase: 0,
            minDigits: 3,
            minSymbols: 0,
        );

        $this->assertSame(24, $config->getLength());
        $this->assertTrue($config->isIncludeLowercase());
        $this->assertFalse($config->isIncludeUppercase());
        $this->assertTrue($config->isIncludeDigits());
        $this->assertFalse($config->isIncludeSymbols());
        $this->assertSame('XYZ', $config->getCustomCharacters());
        $this->assertSame('l1O0', $config->getExcludeCharacters());
        $this->assertSame(2, $config->getMinLowercase());
        $this->assertSame(3, $config->getMinDigits());
    }

    public function testSetLengthTooShort(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Password length must be at least 4');
        new Config(length: 3);
    }

    public function testSetLengthTooLong(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Password length must not exceed 256');
        new Config(length: 257);
    }

    public function testSetLengthBoundaryValues(): void
    {
        $config4 = new Config(length: 4);
        $this->assertSame(4, $config4->getLength());

        $config256 = new Config(length: 256);
        $this->assertSame(256, $config256->getLength());
    }

    public function testSetLengthAfterConstruction(): void
    {
        $config = new Config();
        $config->setLength(32);
        $this->assertSame(32, $config->getLength());
    }

    public function testSetLengthAfterConstructionTooShort(): void
    {
        $config = new Config();
        $this->expectException(\InvalidArgumentException::class);
        $config->setLength(2);
    }

    public function testSetLengthAfterConstructionTooLong(): void
    {
        $config = new Config();
        $this->expectException(\InvalidArgumentException::class);
        $config->setLength(300);
    }

    public function testMinimumRequirementsExceedLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sum of minimum character requirements');
        new Config(
            length: 8,
            minLowercase: 3,
            minUppercase: 3,
            minDigits: 3,
            minSymbols: 0,
        );
    }

    public function testGetTotalMinimumRequired(): void
    {
        $config = new Config(
            length: 20,
            minLowercase: 2,
            minUppercase: 3,
            minDigits: 4,
            minSymbols: 1,
        );
        $this->assertSame(10, $config->getTotalMinimumRequired());
    }

    public function testFromArray(): void
    {
        $config = Config::fromArray([
            'length' => 20,
            'includeLowercase' => false,
            'includeUppercase' => true,
            'includeDigits' => true,
            'includeSymbols' => false,
            'customCharacters' => 'AB',
            'excludeCharacters' => 'CD',
            'minLowercase' => 1,
            'minUppercase' => 2,
            'minDigits' => 3,
            'minSymbols' => 0,
        ]);

        $this->assertSame(20, $config->getLength());
        $this->assertFalse($config->isIncludeLowercase());
        $this->assertTrue($config->isIncludeUppercase());
        $this->assertFalse($config->isIncludeSymbols());
        $this->assertSame('AB', $config->getCustomCharacters());
        $this->assertSame('CD', $config->getExcludeCharacters());
        $this->assertSame(1, $config->getMinLowercase());
        $this->assertSame(2, $config->getMinUppercase());
        $this->assertSame(3, $config->getMinDigits());
    }

    public function testFromArrayDefaults(): void
    {
        $config = Config::fromArray([]);
        $this->assertSame(16, $config->getLength());
        $this->assertTrue($config->isIncludeLowercase());
    }

    public function testToArray(): void
    {
        $config = new Config(
            length: 12,
            includeLowercase: true,
            includeUppercase: false,
            includeDigits: true,
            includeSymbols: false,
        );
        $array = $config->toArray();

        $this->assertSame(12, $array['length']);
        $this->assertTrue($array['includeLowercase']);
        $this->assertFalse($array['includeUppercase']);
        $this->assertTrue($array['includeDigits']);
        $this->assertFalse($array['includeSymbols']);
    }

    public function testFromArrayRoundTrip(): void
    {
        $original = new Config(
            length: 20,
            includeLowercase: true,
            includeUppercase: false,
            includeDigits: true,
            includeSymbols: true,
            minLowercase: 2,
            minDigits: 3,
        );

        $restored = Config::fromArray($original->toArray());
        $this->assertSame($original->toArray(), $restored->toArray());
    }

    public function testBuildCharacterPoolAllEnabled(): void
    {
        $config = new Config();
        $pool = $config->buildCharacterPool();

        $this->assertStringContainsString('a', $pool);
        $this->assertStringContainsString('Z', $pool);
        $this->assertStringContainsString('5', $pool);
        $this->assertStringContainsString('!', $pool);
    }

    public function testBuildCharacterPoolOnlyDigits(): void
    {
        $config = new Config(
            includeLowercase: false,
            includeUppercase: false,
            includeDigits: true,
            includeSymbols: false,
        );
        $pool = $config->buildCharacterPool();

        $this->assertSame(CharacterSet::DIGITS, $pool);
    }

    public function testBuildCharacterPoolWithExclusions(): void
    {
        $config = new Config(excludeCharacters: 'aeiouAEIOU');
        $pool = $config->buildCharacterPool();

        $this->assertStringNotContainsString('a', $pool);
        $this->assertStringNotContainsString('E', $pool);
    }

    public function testBuildCharacterPoolWithCustomCharacters(): void
    {
        $config = new Config(
            includeLowercase: false,
            includeUppercase: false,
            includeDigits: false,
            includeSymbols: false,
            customCharacters: 'XYZ',
        );
        $pool = $config->buildCharacterPool();

        $this->assertSame('XYZ', $pool);
    }

    public function testBuildCharacterPoolEmptyThrows(): void
    {
        $config = new Config(
            includeLowercase: false,
            includeUppercase: false,
            includeDigits: false,
            includeSymbols: false,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No characters available');
        $config->buildCharacterPool();
    }
}
