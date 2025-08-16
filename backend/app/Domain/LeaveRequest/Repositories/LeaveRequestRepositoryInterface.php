<?php

namespace App\Domain\LeaveRequest\Repositories;

use App\Domain\LeaveRequest\Entities\LeaveRequest;
use App\Domain\LeaveRequest\ValueObjects\LeaveRequestId;
use App\Domain\LeaveRequest\ValueObjects\DatePeriod;
use App\Domain\User\ValueObjects\UserId;

interface LeaveRequestRepositoryInterface
{
    public function findById(LeaveRequestId $id): ?LeaveRequest;

    public function findByUserId(UserId $userId): array;

    public function findPendingRequests(): array;

    public function findAll(): array;

    public function save(LeaveRequest $leaveRequest): void;

    public function delete(LeaveRequestId $id): void;

    public function hasOverlappingRequest(
        UserId $userId, 
        DatePeriod $period, 
        ?LeaveRequestId $excludeId = null
    ): bool;

    public function getApprovedDaysForUser(UserId $userId): int;
}