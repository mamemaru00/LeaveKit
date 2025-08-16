<?php

namespace App\Infrastructure\Repositories;

use App\Domain\LeaveRequest\Entities\LeaveRequest;
use App\Domain\LeaveRequest\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\LeaveRequest\ValueObjects\LeaveRequestId;
use App\Domain\LeaveRequest\ValueObjects\DatePeriod;
use App\Domain\LeaveRequest\ValueObjects\LeaveRequestStatus;
use App\Domain\User\ValueObjects\UserId;
use App\Models\LeaveRequest as EloquentLeaveRequest;
use Carbon\Carbon;

class EloquentLeaveRequestRepository implements LeaveRequestRepositoryInterface
{
    public function findById(LeaveRequestId $id): ?LeaveRequest
    {
        $eloquentLeaveRequest = EloquentLeaveRequest::find($id->getValue());
        
        if (!$eloquentLeaveRequest) {
            return null;
        }

        return $this->toDomainEntity($eloquentLeaveRequest);
    }

    public function findByUserId(UserId $userId): array
    {
        $eloquentLeaveRequests = EloquentLeaveRequest::where('user_id', $userId->getValue())
            ->orderBy('created_at', 'desc')
            ->get();
        
        return $eloquentLeaveRequests->map(function ($eloquentLeaveRequest) {
            return $this->toDomainEntity($eloquentLeaveRequest);
        })->toArray();
    }

    public function findPendingRequests(): array
    {
        $eloquentLeaveRequests = EloquentLeaveRequest::where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return $eloquentLeaveRequests->map(function ($eloquentLeaveRequest) {
            return $this->toDomainEntity($eloquentLeaveRequest);
        })->toArray();
    }

    public function findAll(): array
    {
        $eloquentLeaveRequests = EloquentLeaveRequest::orderBy('created_at', 'desc')->get();
        
        return $eloquentLeaveRequests->map(function ($eloquentLeaveRequest) {
            return $this->toDomainEntity($eloquentLeaveRequest);
        })->toArray();
    }

    public function save(LeaveRequest $leaveRequest): void
    {
        $eloquentLeaveRequest = EloquentLeaveRequest::find($leaveRequest->getId()->getValue());
        
        if (!$eloquentLeaveRequest) {
            $eloquentLeaveRequest = new EloquentLeaveRequest();
        }

        $eloquentLeaveRequest->user_id = $leaveRequest->getUserId()->getValue();
        $eloquentLeaveRequest->start_date = $leaveRequest->getPeriod()->getStartDate();
        $eloquentLeaveRequest->end_date = $leaveRequest->getPeriod()->getEndDate();
        $eloquentLeaveRequest->days = $leaveRequest->getDays();
        $eloquentLeaveRequest->reason = $leaveRequest->getReason();
        $eloquentLeaveRequest->status = $leaveRequest->getStatus()->getValue();
        $eloquentLeaveRequest->approved_by = $leaveRequest->getApprovedBy()?->getValue();
        $eloquentLeaveRequest->approved_at = $leaveRequest->getApprovedAt();

        $eloquentLeaveRequest->save();

        // Update the domain entity with the generated ID if it's a new leave request
        if ($leaveRequest->getId()->getValue() === 0) {
            $reflection = new \ReflectionClass($leaveRequest);
            $idProperty = $reflection->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue($leaveRequest, new LeaveRequestId($eloquentLeaveRequest->id));
        }
    }

    public function delete(LeaveRequestId $id): void
    {
        EloquentLeaveRequest::destroy($id->getValue());
    }

    public function hasOverlappingRequest(
        UserId $userId, 
        DatePeriod $period, 
        ?LeaveRequestId $excludeId = null
    ): bool {
        $query = EloquentLeaveRequest::where('user_id', $userId->getValue())
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($period) {
                $startDate = $period->getStartDate()->format('Y-m-d');
                $endDate = $period->getEndDate()->format('Y-m-d');
                
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($subQ) use ($startDate, $endDate) {
                      $subQ->where('start_date', '<=', $startDate)
                           ->where('end_date', '>=', $endDate);
                  });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId->getValue());
        }

        return $query->exists();
    }

    public function getApprovedDaysForUser(UserId $userId): int
    {
        return EloquentLeaveRequest::where('user_id', $userId->getValue())
            ->where('status', 'approved')
            ->sum('days');
    }

    private function toDomainEntity(EloquentLeaveRequest $eloquentLeaveRequest): LeaveRequest
    {
        $leaveRequest = new LeaveRequest(
            new LeaveRequestId($eloquentLeaveRequest->id),
            new UserId($eloquentLeaveRequest->user_id),
            new DatePeriod(
                Carbon::parse($eloquentLeaveRequest->start_date),
                Carbon::parse($eloquentLeaveRequest->end_date)
            ),
            $eloquentLeaveRequest->days,
            $eloquentLeaveRequest->reason,
            Carbon::parse($eloquentLeaveRequest->created_at)
        );

        // Set status using reflection since the constructor sets it to pending
        $reflection = new \ReflectionClass($leaveRequest);
        $statusProperty = $reflection->getProperty('status');
        $statusProperty->setAccessible(true);
        $statusProperty->setValue($leaveRequest, new LeaveRequestStatus($eloquentLeaveRequest->status));

        if ($eloquentLeaveRequest->approved_by) {
            $approvedByProperty = $reflection->getProperty('approvedBy');
            $approvedByProperty->setAccessible(true);
            $approvedByProperty->setValue($leaveRequest, new UserId($eloquentLeaveRequest->approved_by));
        }

        if ($eloquentLeaveRequest->approved_at) {
            $approvedAtProperty = $reflection->getProperty('approvedAt');
            $approvedAtProperty->setAccessible(true);
            $approvedAtProperty->setValue($leaveRequest, Carbon::parse($eloquentLeaveRequest->approved_at));
        }

        return $leaveRequest;
    }
}