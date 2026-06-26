<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Formats passwords for display, storage, or copy-paste convenience.
 */
class Formatter
{
    public function chunk(string $password, int $size = 4, string $separator = '-'): string
    {
        if ($size < 1) {
            throw new \InvalidArgumentException('Chunk size must be at least 1');
        }

        return implode($separator, str_split($password, $size));
    }

    public function mask(string $password, int $visibleStart = 2, int $visibleEnd = 2, string $maskChar = '*'): string
    {
        $len = mb_strlen($password);
        if ($len <= $visibleStart + $visibleEnd) {
            return str_repeat($maskChar, $len);
        }

        $start = mb_substr($password, 0, $visibleStart);
        $end = mb_substr($password, -$visibleEnd);
        $masked = str_repeat($maskChar, $len - $visibleStart - $visibleEnd);

        return $start . $masked . $end;
    }

    public function phonetic(string $password): string
    {
        $nato = [
            'a' => 'alpha', 'b' => 'bravo', 'c' => 'charlie', 'd' => 'delta',
            'e' => 'echo', 'f' => 'foxtrot', 'g' => 'golf', 'h' => 'hotel',
            'i' => 'india', 'j' => 'juliet', 'k' => 'kilo', 'l' => 'lima',
            'm' => 'mike', 'n' => 'november', 'o' => 'oscar', 'p' => 'papa',
            'q' => 'quebec', 'r' => 'romeo', 's' => 'sierra', 't' => 'tango',
            'u' => 'uniform', 'v' => 'victor', 'w' => 'whiskey', 'x' => 'x-ray',
            'y' => 'yankee', 'z' => 'zulu',
        ];

        $digitWords = [
            '0' => 'zero', '1' => 'one', '2' => 'two', '3' => 'three',
            '4' => 'four', '5' => 'five', '6' => 'six', '7' => 'seven',
            '8' => 'eight', '9' => 'nine',
        ];

        $result = [];
        $len = mb_strlen($password);

        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($password, $i, 1);
            $lower = mb_strtolower($char);

            if (isset($nato[$lower])) {
                $word = $nato[$lower];
                $result[] = ($char !== $lower) ? strtoupper($word) : $word;
            } elseif (isset($digitWords[$char])) {
                $result[] = $digitWords[$char];
            } else {
                $result[] = $char;
            }
        }

        return implode(' ', $result);
    }

    public function toJson(string $password, ?StrengthResult $strengthResult = null): string
    {
        $data = ['password' => $password];

        if ($strengthResult !== null) {
            $data['strength'] = $strengthResult->toArray();
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        return $json;
    }

    public function obfuscate(string $password): string
    {
        $chars = str_split($password);
        $result = [];

        foreach ($chars as $char) {
            $result[] = '&#' . ord($char) . ';';
        }

        return implode('', $result);
    }

    public function toCsv(array $passwords, bool $includeHeader = true): string
    {
        $lines = [];

        if ($includeHeader) {
            $lines[] = 'index,password,length';
        }

        foreach ($passwords as $index => $password) {
            $escaped = str_replace('"', '""', $password);
            $lines[] = ($index + 1) . ',"' . $escaped . '",' . strlen($password);
        }

        return implode("\n", $lines) . "\n";
    }
}
