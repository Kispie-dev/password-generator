<?php

declare(strict_types=1);

namespace PasswordGenerator\Tests;

use PHPUnit\Framework\TestCase;
use PasswordGenerator\Formatter;
use PasswordGenerator\StrengthChecker;
use PasswordGenerator\StrengthResult;

class FormatterTest extends TestCase
{
    private Formatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new Formatter();
    }

    public function testChunkDefaultSizeAndSeparator(): void
    {
        $result = $this->formatter->chunk('ABCDEFGHIJKL');
        $this->assertSame('ABCD-EFGH-IJKL', $result);
    }

    public function testChunkCustomSizeAndSeparator(): void
    {
        $result = $this->formatter->chunk('ABCDEFGHIJKL', 3, '.');
        $this->assertSame('ABC.DEF.GHI.JKL', $result);
    }

    public function testChunkSingleCharSize(): void
    {
        $result = $this->formatter->chunk('ABC', 1, ' ');
        $this->assertSame('A B C', $result);
    }

    public function testChunkThrowsForZeroSize(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->formatter->chunk('ABC', 0);
    }

    public function testChunkWithPasswordLengthNotDivisible(): void
    {
        $result = $this->formatter->chunk('ABCDE', 2, '-');
        $this->assertSame('AB-CD-E', $result);
    }

    public function testMaskDefault(): void
    {
        $result = $this->formatter->mask('MyPassword123');
        $this->assertSame('My*********23', $result);
    }

    public function testMaskCustomVisibility(): void
    {
        $result = $this->formatter->mask('SecretPass', 3, 3);
        $this->assertSame('Sec****ass', $result);
    }

    public function testMaskCustomChar(): void
    {
        $result = $this->formatter->mask('SecretPass', 2, 2, '#');
        $this->assertSame('Se######ss', $result);
    }

    public function testMaskShortPasswordFullyMasked(): void
    {
        $result = $this->formatter->mask('AB', 2, 2);
        $this->assertSame('**', $result);
    }

    public function testMaskExactVisibleLength(): void
    {
        $result = $this->formatter->mask('ABCD', 2, 2);
        $this->assertSame('****', $result);
    }

    public function testPhoneticLowercase(): void
    {
        $result = $this->formatter->phonetic('abc');
        $this->assertSame('alpha bravo charlie', $result);
    }

    public function testPhoneticUppercase(): void
    {
        $result = $this->formatter->phonetic('ABC');
        $this->assertSame('ALPHA BRAVO CHARLIE', $result);
    }

    public function testPhoneticDigits(): void
    {
        $result = $this->formatter->phonetic('012');
        $this->assertSame('zero one two', $result);
    }

    public function testPhoneticAllDigits(): void
    {
        $result = $this->formatter->phonetic('0123456789');
        $this->assertSame('zero one two three four five six seven eight nine', $result);
    }

    public function testPhoneticMixed(): void
    {
        $result = $this->formatter->phonetic('a1B!');
        $this->assertSame('alpha one BRAVO !', $result);
    }

    public function testPhoneticSymbolsPassedThrough(): void
    {
        $result = $this->formatter->phonetic('!@#');
        $this->assertSame('! @ #', $result);
    }

    public function testPhoneticAllLetters(): void
    {
        $result = $this->formatter->phonetic('xyz');
        $this->assertSame('x-ray yankee zulu', $result);
    }

    public function testToJsonWithoutStrength(): void
    {
        $json = $this->formatter->toJson('MyPass123');
        $decoded = json_decode($json, true);
        $this->assertSame('MyPass123', $decoded['password']);
        $this->assertArrayNotHasKey('strength', $decoded);
    }

    public function testToJsonWithStrength(): void
    {
        $checker = new StrengthChecker();
        $strengthResult = $checker->check('X#9mK!pL2vR@wZ7q');

        $json = $this->formatter->toJson('X#9mK!pL2vR@wZ7q', $strengthResult);
        $decoded = json_decode($json, true);

        $this->assertSame('X#9mK!pL2vR@wZ7q', $decoded['password']);
        $this->assertArrayHasKey('strength', $decoded);
        $this->assertArrayHasKey('score', $decoded['strength']);
        $this->assertArrayHasKey('entropy', $decoded['strength']);
    }

    public function testObfuscate(): void
    {
        $result = $this->formatter->obfuscate('AB');
        $this->assertSame('&#65;&#66;', $result);
    }

    public function testObfuscateSymbols(): void
    {
        $result = $this->formatter->obfuscate('!@');
        $this->assertSame('&#33;&#64;', $result);
    }

    public function testToCsvWithHeader(): void
    {
        $csv = $this->formatter->toCsv(['pass1', 'pass2']);
        $lines = explode("\n", trim($csv));
        $this->assertSame('index,password,length', $lines[0]);
        $this->assertSame('1,"pass1",5', $lines[1]);
        $this->assertSame('2,"pass2",5', $lines[2]);
    }

    public function testToCsvWithoutHeader(): void
    {
        $csv = $this->formatter->toCsv(['pass1'], false);
        $lines = explode("\n", trim($csv));
        $this->assertSame('1,"pass1",5', $lines[0]);
    }

    public function testToCsvEscapesQuotes(): void
    {
        $csv = $this->formatter->toCsv(['pa"ss']);
        $lines = explode("\n", trim($csv));
        $this->assertSame('1,"pa""ss",5', $lines[1]);
    }

    public function testToCsvEmptyArray(): void
    {
        $csv = $this->formatter->toCsv([], true);
        $this->assertSame("index,password,length\n", $csv);
    }
}
