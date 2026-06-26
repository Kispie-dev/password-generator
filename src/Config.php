<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Configuration for password generation.
 */
class Config
{
    private int $length;
    private bool $includeLowercase;
    private bool $includeUppercase;
    private bool $includeDigits;
    private bool $includeSymbols;
    private string $customCharacters;
    private string $excludeCharacters;
    private int $minLowercase;
    private int $minUppercase;
    private int $minDigits;
    private int $minSymbols;

    public function __construct(
        int $length = 16,
        bool $includeLowercase = true,
        bool $includeUppercase = true,
        bool $includeDigits = true,
        bool $includeSymbols = true,
        string $customCharacters = '',
        string $excludeCharacters = '',
        int $minLowercase = 0,
        int $minUppercase = 0,
        int $minDigits = 0,
        int $minSymbols = 0,
    ) {
        $this->setLength($length);
        $this->includeLowercase = $includeLowercase;
        $this->includeUppercase = $includeUppercase;
        $this->includeDigits = $includeDigits;
        $this->includeSymbols = $includeSymbols;
        $this->customCharacters = $customCharacters;
        $this->excludeCharacters = $excludeCharacters;
        $this->minLowercase = $minLowercase;
        $this->minUppercase = $minUppercase;
        $this->minDigits = $minDigits;
        $this->minSymbols = $minSymbols;

        $this->validateMinimums();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            length: $data['length'] ?? 16,
            includeLowercase: $data['includeLowercase'] ?? true,
            includeUppercase: $data['includeUppercase'] ?? true,
            includeDigits: $data['includeDigits'] ?? true,
            includeSymbols: $data['includeSymbols'] ?? true,
            customCharacters: $data['customCharacters'] ?? '',
            excludeCharacters: $data['excludeCharacters'] ?? '',
            minLowercase: $data['minLowercase'] ?? 0,
            minUppercase: $data['minUppercase'] ?? 0,
            minDigits: $data['minDigits'] ?? 0,
            minSymbols: $data['minSymbols'] ?? 0,
        );
    }

    public function toArray(): array
    {
        return [
            'length' => $this->length,
            'includeLowercase' => $this->includeLowercase,
            'includeUppercase' => $this->includeUppercase,
            'includeDigits' => $this->includeDigits,
            'includeSymbols' => $this->includeSymbols,
            'customCharacters' => $this->customCharacters,
            'excludeCharacters' => $this->excludeCharacters,
            'minLowercase' => $this->minLowercase,
            'minUppercase' => $this->minUppercase,
            'minDigits' => $this->minDigits,
            'minSymbols' => $this->minSymbols,
        ];
    }

    public function getLength(): int
    {
        return $this->length;
    }

    public function setLength(int $length): void
    {
        if ($length < 4) {
            throw new \InvalidArgumentException('Password length must be at least 4');
        }
        if ($length > 256) {
            throw new \InvalidArgumentException('Password length must not exceed 256');
        }
        $this->length = $length;
    }

    public function isIncludeLowercase(): bool
    {
        return $this->includeLowercase;
    }

    public function isIncludeUppercase(): bool
    {
        return $this->includeUppercase;
    }

    public function isIncludeDigits(): bool
    {
        return $this->includeDigits;
    }

    public function isIncludeSymbols(): bool
    {
        return $this->includeSymbols;
    }

    public function getCustomCharacters(): string
    {
        return $this->customCharacters;
    }

    public function getExcludeCharacters(): string
    {
        return $this->excludeCharacters;
    }

    public function getMinLowercase(): int
    {
        return $this->minLowercase;
    }

    public function getMinUppercase(): int
    {
        return $this->minUppercase;
    }

    public function getMinDigits(): int
    {
        return $this->minDigits;
    }

    public function getMinSymbols(): int
    {
        return $this->minSymbols;
    }

    public function getTotalMinimumRequired(): int
    {
        return $this->minLowercase + $this->minUppercase + $this->minDigits + $this->minSymbols;
    }

    public function buildCharacterPool(): string
    {
        $pool = '';

        if ($this->includeLowercase) {
            $pool .= CharacterSet::LOWERCASE;
        }
        if ($this->includeUppercase) {
            $pool .= CharacterSet::UPPERCASE;
        }
        if ($this->includeDigits) {
            $pool .= CharacterSet::DIGITS;
        }
        if ($this->includeSymbols) {
            $pool .= CharacterSet::SYMBOLS;
        }
        if ($this->customCharacters !== '') {
            $pool .= $this->customCharacters;
        }

        if ($this->excludeCharacters !== '') {
            $excluded = str_split($this->excludeCharacters);
            $pool = str_replace($excluded, '', $pool);
        }

        if ($pool === '') {
            throw new \RuntimeException('No characters available for password generation');
        }

        return $pool;
    }

    private function validateMinimums(): void
    {
        $total = $this->getTotalMinimumRequired();
        if ($total > $this->length) {
            throw new \InvalidArgumentException(
                "Sum of minimum character requirements ({$total}) exceeds password length ({$this->length})"
            );
        }
    }
}
