<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Defines available character sets for password generation.
 */
class CharacterSet
{
    public const LOWERCASE = 'abcdefghijklmnopqrstuvwxyz';
    public const UPPERCASE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    public const DIGITS = '0123456789';
    public const SYMBOLS = '!@#$%^&*()-_=+[]{}|;:,.<>?/~`';

    private string $characters;
    private string $label;

    public function __construct(string $characters, string $label = 'custom')
    {
        if ($characters === '') {
            throw new \InvalidArgumentException('Character set cannot be empty');
        }
        $this->characters = $this->removeDuplicates($characters);
        $this->label = $label;
    }

    public static function lowercase(): self
    {
        return new self(self::LOWERCASE, 'lowercase');
    }

    public static function uppercase(): self
    {
        return new self(self::UPPERCASE, 'uppercase');
    }

    public static function digits(): self
    {
        return new self(self::DIGITS, 'digits');
    }

    public static function symbols(): self
    {
        return new self(self::SYMBOLS, 'symbols');
    }

    public static function alphanumeric(): self
    {
        return new self(self::LOWERCASE . self::UPPERCASE . self::DIGITS, 'alphanumeric');
    }

    public static function all(): self
    {
        return new self(
            self::LOWERCASE . self::UPPERCASE . self::DIGITS . self::SYMBOLS,
            'all'
        );
    }

    public function getCharacters(): string
    {
        return $this->characters;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function length(): int
    {
        return mb_strlen($this->characters);
    }

    public function contains(string $char): bool
    {
        return mb_strpos($this->characters, $char) !== false;
    }

    public function merge(self $other): self
    {
        return new self(
            $this->characters . $other->characters,
            $this->label . '+' . $other->label
        );
    }

    private function removeDuplicates(string $input): string
    {
        $seen = [];
        $result = '';
        $len = mb_strlen($input);
        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($input, $i, 1);
            if (!isset($seen[$char])) {
                $seen[$char] = true;
                $result .= $char;
            }
        }
        return $result;
    }
}
