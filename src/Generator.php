<?php

declare(strict_types=1);

namespace PasswordGenerator;

/**
 * Generates cryptographically secure passwords based on a Config.
 */
class Generator
{
    private Config $config;

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? new Config();
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function setConfig(Config $config): void
    {
        $this->config = $config;
    }

    public function generate(): string
    {
        $pool = $this->config->buildCharacterPool();
        $poolLength = strlen($pool);
        $password = '';

        $password .= $this->pickRequiredCharacters();

        $remaining = $this->config->getLength() - strlen($password);
        for ($i = 0; $i < $remaining; $i++) {
            $password .= $pool[random_int(0, $poolLength - 1)];
        }

        return $this->shuffle($password);
    }

    public function generateMultiple(int $count): array
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('Count must be at least 1');
        }

        $passwords = [];
        for ($i = 0; $i < $count; $i++) {
            $passwords[] = $this->generate();
        }

        return $passwords;
    }

    public function generateFromPreset(string $preset): string
    {
        $config = match ($preset) {
            'pin' => new Config(length: 6, includeLowercase: false, includeUppercase: false, includeDigits: true, includeSymbols: false),
            'simple' => new Config(length: 8, includeLowercase: true, includeUppercase: false, includeDigits: true, includeSymbols: false),
            'medium' => new Config(length: 12, includeLowercase: true, includeUppercase: true, includeDigits: true, includeSymbols: false),
            'strong' => new Config(length: 16, includeLowercase: true, includeUppercase: true, includeDigits: true, includeSymbols: true),
            'paranoid' => new Config(length: 32, includeLowercase: true, includeUppercase: true, includeDigits: true, includeSymbols: true),
            default => throw new \InvalidArgumentException("Unknown preset: {$preset}"),
        };

        $originalConfig = $this->config;
        $this->config = $config;
        $password = $this->generate();
        $this->config = $originalConfig;

        return $password;
    }

    private function pickRequiredCharacters(): string
    {
        $required = '';

        $minLower = $this->config->getMinLowercase();
        $minUpper = $this->config->getMinUppercase();
        $minDigits = $this->config->getMinDigits();
        $minSymbols = $this->config->getMinSymbols();

        $excluded = $this->config->getExcludeCharacters();

        if ($minLower > 0) {
            $required .= $this->pickFromSet($this->filterExcluded(CharacterSet::LOWERCASE, $excluded), $minLower);
        }
        if ($minUpper > 0) {
            $required .= $this->pickFromSet($this->filterExcluded(CharacterSet::UPPERCASE, $excluded), $minUpper);
        }
        if ($minDigits > 0) {
            $required .= $this->pickFromSet($this->filterExcluded(CharacterSet::DIGITS, $excluded), $minDigits);
        }
        if ($minSymbols > 0) {
            $required .= $this->pickFromSet($this->filterExcluded(CharacterSet::SYMBOLS, $excluded), $minSymbols);
        }

        return $required;
    }

    private function pickFromSet(string $set, int $count): string
    {
        if ($set === '') {
            throw new \RuntimeException('Cannot pick from an empty character set');
        }

        $result = '';
        $len = strlen($set);
        for ($i = 0; $i < $count; $i++) {
            $result .= $set[random_int(0, $len - 1)];
        }
        return $result;
    }

    private function filterExcluded(string $set, string $excluded): string
    {
        if ($excluded === '') {
            return $set;
        }
        return str_replace(str_split($excluded), '', $set);
    }

    private function shuffle(string $password): string
    {
        $chars = str_split($password);
        $len = count($chars);

        for ($i = $len - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
