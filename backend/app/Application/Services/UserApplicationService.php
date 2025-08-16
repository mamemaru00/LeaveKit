<?php

namespace App\Application\Services;

use App\Domain\User\Entities\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Domain\User\ValueObjects\UserId;
use App\Domain\User\ValueObjects\Email;
use App\Domain\User\ValueObjects\UserRole;

class UserApplicationService
{
    private UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function createUser(
        string $name,
        string $email,
        string $role,
        int $annualLeaveDays,
        int $carryoverDays = 0
    ): int {
        $emailVO = new Email($email);
        $roleVO = new UserRole($role);

        if ($this->userRepository->findByEmail($emailVO)) {
            throw new \InvalidArgumentException('User with this email already exists');
        }

        $user = new User(
            new UserId(0), // Will be set by repository
            $name,
            $emailVO,
            $roleVO,
            $annualLeaveDays,
            $carryoverDays
        );

        $this->userRepository->save($user);
        
        return $user->getId()->getValue();
    }

    public function updateUser(
        int $userId,
        string $name,
        string $email,
        string $role,
        int $annualLeaveDays,
        int $carryoverDays
    ): void {
        $user = $this->userRepository->findById(new UserId($userId));
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        $emailVO = new Email($email);
        $existingUser = $this->userRepository->findByEmail($emailVO);
        if ($existingUser && !$existingUser->getId()->equals($user->getId())) {
            throw new \InvalidArgumentException('User with this email already exists');
        }

        $user->updateName($name);
        $user->updateEmail($emailVO);
        $user->updateRole(new UserRole($role));
        $user->updateAnnualLeaveDays($annualLeaveDays);
        $user->updateCarryoverDays($carryoverDays);

        $this->userRepository->save($user);
    }

    public function deleteUser(int $userId): void
    {
        $this->userRepository->delete(new UserId($userId));
    }

    public function getUserById(int $userId): ?User
    {
        return $this->userRepository->findById(new UserId($userId));
    }

    public function getUserByEmail(string $email): ?User
    {
        return $this->userRepository->findByEmail(new Email($email));
    }

    public function getAllUsers(): array
    {
        return $this->userRepository->findAll();
    }

    public function getUserRemainingLeaveDays(int $userId): int
    {
        $user = $this->userRepository->findById(new UserId($userId));
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        $usedDays = $this->userRepository->getUsedLeaveDays(new UserId($userId));
        return $user->calculateRemainingLeaveDays($usedDays);
    }
}