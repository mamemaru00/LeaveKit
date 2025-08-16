<?php

namespace App\Domain\User\Repositories;

use App\Domain\User\Entities\User;
use App\Domain\User\ValueObjects\UserId;
use App\Domain\User\ValueObjects\Email;

interface UserRepositoryInterface
{
    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    public function findAll(): array;

    public function save(User $user): void;

    public function delete(UserId $id): void;

    public function exists(UserId $id): bool;

    public function getUsedLeaveDays(UserId $userId): int;
}