<?php

namespace App\Domain\User\ValueObjects;

class UserRole
{
    private const ADMIN = 'admin';
    private const USER = 'user';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, [self::ADMIN, self::USER])) {
            throw new \InvalidArgumentException('Invalid user role');
        }
        $this->value = $value;
    }

    public static function admin(): self
    {
        return new self(self::ADMIN);
    }

    public static function user(): self
    {
        return new self(self::USER);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isAdmin(): bool
    {
        return $this->value === self::ADMIN;
    }

    public function isUser(): bool
    {
        return $this->value === self::USER;
    }

    public function equals(UserRole $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}