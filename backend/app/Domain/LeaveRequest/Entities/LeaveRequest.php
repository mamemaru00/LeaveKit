<?php

namespace App\Domain\LeaveRequest\Entities;

use App\Domain\LeaveRequest\ValueObjects\LeaveRequestId;
use App\Domain\LeaveRequest\ValueObjects\DatePeriod;
use App\Domain\LeaveRequest\ValueObjects\LeaveRequestStatus;
use App\Domain\User\ValueObjects\UserId;
use Carbon\Carbon;

class LeaveRequest
{
    private LeaveRequestId $id;
    private UserId $userId;
    private DatePeriod $period;
    private int $days;
    private string $reason;
    private LeaveRequestStatus $status;
    private ?UserId $approvedBy;
    private ?Carbon $approvedAt;
    private Carbon $createdAt;

    public function __construct(
        LeaveRequestId $id,
        UserId $userId,
        DatePeriod $period,
        int $days,
        string $reason,
        Carbon $createdAt
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->period = $period;
        $this->days = $days;
        $this->reason = $reason;
        $this->status = LeaveRequestStatus::pending();
        $this->approvedBy = null;
        $this->approvedAt = null;
        $this->createdAt = $createdAt;
    }

    public function getId(): LeaveRequestId
    {
        return $this->id;
    }

    public function getUserId(): UserId
    {
        return $this->userId;
    }

    public function getPeriod(): DatePeriod
    {
        return $this->period;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getStatus(): LeaveRequestStatus
    {
        return $this->status;
    }

    public function getApprovedBy(): ?UserId
    {
        return $this->approvedBy;
    }

    public function getApprovedAt(): ?Carbon
    {
        return $this->approvedAt;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function approve(UserId $approvedBy): void
    {
        if ($this->status->isApproved()) {
            throw new \DomainException('Leave request is already approved');
        }
        if ($this->status->isRejected()) {
            throw new \DomainException('Cannot approve a rejected leave request');
        }

        $this->status = LeaveRequestStatus::approved();
        $this->approvedBy = $approvedBy;
        $this->approvedAt = Carbon::now();
    }

    public function reject(UserId $rejectedBy): void
    {
        if ($this->status->isApproved()) {
            throw new \DomainException('Cannot reject an approved leave request');
        }
        if ($this->status->isRejected()) {
            throw new \DomainException('Leave request is already rejected');
        }

        $this->status = LeaveRequestStatus::rejected();
        $this->approvedBy = $rejectedBy;
        $this->approvedAt = Carbon::now();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function isRejected(): bool
    {
        return $this->status->isRejected();
    }

    public function updateReason(string $reason): void
    {
        if (!$this->isPending()) {
            throw new \DomainException('Cannot update reason for non-pending request');
        }
        $this->reason = $reason;
    }

    public function updatePeriod(DatePeriod $period, int $days): void
    {
        if (!$this->isPending()) {
            throw new \DomainException('Cannot update period for non-pending request');
        }
        $this->period = $period;
        $this->days = $days;
    }
}