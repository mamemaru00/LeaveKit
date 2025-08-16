<?php

namespace App\Infrastructure\Repositories;

use App\Domain\User\Entities\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Domain\User\ValueObjects\UserId;
use App\Domain\User\ValueObjects\Email;
use App\Domain\User\ValueObjects\UserRole;
use App\Models\User as EloquentUser;
use App\Models\LeaveRequest as EloquentLeaveRequest;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(UserId $id): ?User
    {
        $eloquentUser = EloquentUser::find($id->getValue());
        
        if (!$eloquentUser) {
            return null;
        }

        return $this->toDomainEntity($eloquentUser);
    }

    public function findByEmail(Email $email): ?User
    {
        $eloquentUser = EloquentUser::where('email', $email->getValue())->first();
        
        if (!$eloquentUser) {
            return null;
        }

        return $this->toDomainEntity($eloquentUser);
    }

    public function findAll(): array
    {
        $eloquentUsers = EloquentUser::all();
        
        return $eloquentUsers->map(function ($eloquentUser) {
            return $this->toDomainEntity($eloquentUser);
        })->toArray();
    }

    public function save(User $user): void
    {
        $eloquentUser = EloquentUser::find($user->getId()->getValue());
        
        if (!$eloquentUser) {
            $eloquentUser = new EloquentUser();
        }

        $eloquentUser->name = $user->getName();
        $eloquentUser->email = $user->getEmail()->getValue();
        $eloquentUser->role = $user->getRole()->getValue();
        $eloquentUser->annual_leave_days = $user->getAnnualLeaveDays();
        $eloquentUser->carryover_days = $user->getCarryoverDays();

        $eloquentUser->save();

        // Update the domain entity with the generated ID if it's a new user
        if ($user->getId()->getValue() === 0) {
            $reflection = new \ReflectionClass($user);
            $idProperty = $reflection->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue($user, new UserId($eloquentUser->id));
        }
    }

    public function delete(UserId $id): void
    {
        EloquentUser::destroy($id->getValue());
    }

    public function exists(UserId $id): bool
    {
        return EloquentUser::where('id', $id->getValue())->exists();
    }

    public function getUsedLeaveDays(UserId $userId): int
    {
        return EloquentLeaveRequest::where('user_id', $userId->getValue())
            ->where('status', 'approved')
            ->sum('days');
    }

    private function toDomainEntity(EloquentUser $eloquentUser): User
    {
        return new User(
            new UserId($eloquentUser->id),
            $eloquentUser->name,
            new Email($eloquentUser->email),
            new UserRole($eloquentUser->role),
            $eloquentUser->annual_leave_days,
            $eloquentUser->carryover_days
        );
    }
}