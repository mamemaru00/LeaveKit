<?php

namespace App\Domain\LeaveRequest\Services;

use App\Domain\LeaveRequest\Entities\LeaveRequest;
use App\Domain\LeaveRequest\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\LeaveRequest\ValueObjects\DatePeriod;
use App\Domain\User\Entities\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Domain\User\ValueObjects\UserId;

class LeaveRequestDomainService
{
    private LeaveRequestRepositoryInterface $leaveRequestRepository;
    private UserRepositoryInterface $userRepository;

    public function __construct(
        LeaveRequestRepositoryInterface $leaveRequestRepository,
        UserRepositoryInterface $userRepository
    ) {
        $this->leaveRequestRepository = $leaveRequestRepository;
        $this->userRepository = $userRepository;
    }

    public function canCreateLeaveRequest(
        UserId $userId, 
        DatePeriod $period, 
        int $requestedDays
    ): bool {
        if ($this->leaveRequestRepository->hasOverlappingRequest($userId, $period)) {
            return false;
        }

        $user = $this->userRepository->findById($userId);
        if (!$user) {
            return false;
        }

        $usedDays = $this->userRepository->getUsedLeaveDays($userId);
        $remainingDays = $user->calculateRemainingLeaveDays($usedDays);
        
        return $remainingDays >= $requestedDays;
    }

    public function validatePeriodNoOverlap(
        UserId $userId, 
        DatePeriod $period, 
        ?int $excludeId = null
    ): void {
        $excludeLeaveRequestId = $excludeId ? new \App\Domain\LeaveRequest\ValueObjects\LeaveRequestId($excludeId) : null;
        
        if ($this->leaveRequestRepository->hasOverlappingRequest($userId, $period, $excludeLeaveRequestId)) {
            throw new \DomainException('The requested period overlaps with an existing leave request');
        }
    }

    public function validateSufficientLeaveDays(UserId $userId, int $requestedDays): void
    {
        $user = $this->userRepository->findById($userId);
        if (!$user) {
            throw new \DomainException('User not found');
        }

        $usedDays = $this->userRepository->getUsedLeaveDays($userId);
        $remainingDays = $user->calculateRemainingLeaveDays($usedDays);
        
        if ($remainingDays < $requestedDays) {
            throw new \DomainException('Insufficient leave days remaining');
        }
    }
}