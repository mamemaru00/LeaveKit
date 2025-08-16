<?php

namespace App\Application\Services;

use App\Domain\LeaveRequest\Entities\LeaveRequest;
use App\Domain\LeaveRequest\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\LeaveRequest\Services\LeaveRequestDomainService;
use App\Domain\LeaveRequest\ValueObjects\LeaveRequestId;
use App\Domain\LeaveRequest\ValueObjects\DatePeriod;
use App\Domain\User\ValueObjects\UserId;
use Carbon\Carbon;

class LeaveRequestApplicationService
{
    private LeaveRequestRepositoryInterface $leaveRequestRepository;
    private LeaveRequestDomainService $domainService;

    public function __construct(
        LeaveRequestRepositoryInterface $leaveRequestRepository,
        LeaveRequestDomainService $domainService
    ) {
        $this->leaveRequestRepository = $leaveRequestRepository;
        $this->domainService = $domainService;
    }

    public function createLeaveRequest(
        int $userId,
        string $startDate,
        string $endDate,
        string $reason
    ): int {
        $userIdVO = new UserId($userId);
        $period = new DatePeriod(
            Carbon::parse($startDate),
            Carbon::parse($endDate)
        );
        $days = $period->calculateWorkdays();

        $this->domainService->validatePeriodNoOverlap($userIdVO, $period);
        $this->domainService->validateSufficientLeaveDays($userIdVO, $days);

        $leaveRequest = new LeaveRequest(
            new LeaveRequestId(0), // Will be set by repository
            $userIdVO,
            $period,
            $days,
            $reason,
            Carbon::now()
        );

        $this->leaveRequestRepository->save($leaveRequest);
        
        return $leaveRequest->getId()->getValue();
    }

    public function approveLeaveRequest(int $requestId, int $approverId): void
    {
        $leaveRequest = $this->leaveRequestRepository->findById(new LeaveRequestId($requestId));
        if (!$leaveRequest) {
            throw new \InvalidArgumentException('Leave request not found');
        }

        $leaveRequest->approve(new UserId($approverId));
        $this->leaveRequestRepository->save($leaveRequest);
    }

    public function rejectLeaveRequest(int $requestId, int $rejectorId): void
    {
        $leaveRequest = $this->leaveRequestRepository->findById(new LeaveRequestId($requestId));
        if (!$leaveRequest) {
            throw new \InvalidArgumentException('Leave request not found');
        }

        $leaveRequest->reject(new UserId($rejectorId));
        $this->leaveRequestRepository->save($leaveRequest);
    }

    public function updateLeaveRequest(
        int $requestId,
        string $startDate,
        string $endDate,
        string $reason
    ): void {
        $leaveRequest = $this->leaveRequestRepository->findById(new LeaveRequestId($requestId));
        if (!$leaveRequest) {
            throw new \InvalidArgumentException('Leave request not found');
        }

        $period = new DatePeriod(
            Carbon::parse($startDate),
            Carbon::parse($endDate)
        );
        $days = $period->calculateWorkdays();

        $this->domainService->validatePeriodNoOverlap(
            $leaveRequest->getUserId(),
            $period,
            $requestId
        );
        $this->domainService->validateSufficientLeaveDays(
            $leaveRequest->getUserId(),
            $days
        );

        $leaveRequest->updatePeriod($period, $days);
        $leaveRequest->updateReason($reason);

        $this->leaveRequestRepository->save($leaveRequest);
    }

    public function deleteLeaveRequest(int $requestId): void
    {
        $this->leaveRequestRepository->delete(new LeaveRequestId($requestId));
    }

    public function getLeaveRequestsForUser(int $userId): array
    {
        return $this->leaveRequestRepository->findByUserId(new UserId($userId));
    }

    public function getAllLeaveRequests(): array
    {
        return $this->leaveRequestRepository->findAll();
    }

    public function getPendingLeaveRequests(): array
    {
        return $this->leaveRequestRepository->findPendingRequests();
    }
}