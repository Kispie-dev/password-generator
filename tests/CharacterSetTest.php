<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\CharacterSet;

class CharacterSetTest extends TestCase
{
    public function testLowercaseFactory(): void
    {
        $set = CharacterSet::lowercase();
        $this->assertSame('lowercase', $set->getLabel());
        $this->assertSame(CharacterSet::LOWERCASE, $set->getCharacters());
        $this->assertSame(26, $set->length());
    }

    public function testUppercaseFactory(): void
    {
        $set = CharacterSet::uppercase();
        $this->assertSame('uppercase', $set->getLabel());
        $this->assertSame(CharacterSet::UPPERCASE, $set->getCharacters());
        $this->assertSame(26, $set->length());
    }

    public function testDigitsFactory(): void
    {
        $set = CharacterSet::digits();
        $this->assertSame('digits', $set->getLabel());
        $this->assertSame(CharacterSet::DIGITS, $set->getCharacters());
        $this->assertSame(10, $set->length());
    }

    public function testSymbolsFactory(): void
    {
        $set = CharacterSet::symbols();
        $this->assertSame('symbols', $set->getLabel());
        $this->assertSame(CharacterSet::SYMBOLS, $set->getCharacters());
    }

    public function testAlphanumericFactory(): void
    {
        $set = CharacterSet::alphanumeric();
        $this->assertSame('alphanumeric', $set->getLabel());
        $this->assertSame(62, $set->length());
    }

    public function testAllFactory(): void
    {
        $set = CharacterSet::all();
        $this->assertSame('all', $set->getLabel());
        $this->assertGreaterThan(62, $set->length());
    }

    public function testCustomCharacterSet(): void
    {
        $set = new CharacterSet('abc123', 'custom-test');
        $this->assertSame('abc123', $set->getCharacters());
        $this->assertSame('custom-test', $set->getLabel());
        $this->assertSame(6, $set->length());
    }

    public function testEmptyCharacterSetThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Character set cannot be empty');
        new CharacterSet('');
    }

    public function testContainsCharacter(): void
    {
        $set = CharacterSet::lowercase();
        $this->assertTrue($set->contains('a'));
        $this->assertTrue($set->contains('z'));
        $this->assertFalse($set->contains('A'));
        $this->assertFalse($set->contains('1'));
    }

    public function testMerge(): void
    {
        $lower = CharacterSet::lowercase();
        $digits = CharacterSet::digits();
        $merged = $lower->merge($digits);

        $this->assertSame(36, $merged->length());
        $this->assertSame('lowercase+digits', $merged->getLabel());
        $this->assertTrue($merged->contains('a'));
        $this->assertTrue($merged->contains('9'));
    }

    public function testDuplicateCharactersRemoved(): void
    {
        $set = new CharacterSet('aabbcc');
        $this->assertSame('abc', $set->getCharacters());
        $this->assertSame(3, $set->length());
    }

    public function testDefaultLabel(): void
    {
        $set = new CharacterSet('xyz');
        $this->assertSame('custom', $set->getLabel());
    }
}
