<?php

namespace App\Domain\User\Entities;

use App\Domain\User\ValueObjects\UserId;
use App\Domain\User\ValueObjects\UserRole;
use App\Domain\User\ValueObjects\Email;

class User
{
    private UserId $id;
    private string $name;
    private Email $email;
    private UserRole $role;
    private int $annualLeaveDays;
    private int $carryoverDays;

    public function __construct(
        UserId $id,
        string $name,
        Email $email,
        UserRole $role,
        int $annualLeaveDays,
        int $carryoverDays
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->role = $role;
        $this->annualLeaveDays = $annualLeaveDays;
        $this->carryoverDays = $carryoverDays;
    }

    public function getId(): UserId
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getRole(): UserRole
    {
        return $this->role;
    }

    public function getAnnualLeaveDays(): int
    {
        return $this->annualLeaveDays;
    }

    public function getCarryoverDays(): int
    {
        return $this->carryoverDays;
    }

    public function isAdmin(): bool
    {
        return $this->role->isAdmin();
    }

    public function calculateRemainingLeaveDays(int $usedDays): int
    {
        return $this->annualLeaveDays + $this->carryoverDays - $usedDays;
    }

    public function updateName(string $name): void
    {
        $this->name = $name;
    }

    public function updateEmail(Email $email): void
    {
        $this->email = $email;
    }

    public function updateRole(UserRole $role): void
    {
        $this->role = $role;
    }

    public function updateAnnualLeaveDays(int $days): void
    {
        if ($days < 0) {
            throw new \InvalidArgumentException('Annual leave days cannot be negative');
        }
        $this->annualLeaveDays = $days;
    }

    public function updateCarryoverDays(int $days): void
    {
        if ($days < 0) {
            throw new \InvalidArgumentException('Carryover days cannot be negative');
        }
        $this->carryoverDays = $days;
    }
}