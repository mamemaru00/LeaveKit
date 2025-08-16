<?php

namespace App\Domain\LeaveRequest\ValueObjects;

use Carbon\Carbon;

class DatePeriod
{
    private Carbon $startDate;
    private Carbon $endDate;

    public function __construct(Carbon $startDate, Carbon $endDate)
    {
        if ($startDate->gt($endDate)) {
            throw new \InvalidArgumentException('Start date cannot be after end date');
        }
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function getStartDate(): Carbon
    {
        return $this->startDate;
    }

    public function getEndDate(): Carbon
    {
        return $this->endDate;
    }

    public function calculateWorkdays(): int
    {
        $workdays = 0;
        $currentDate = $this->startDate->copy();
        
        while ($currentDate->lte($this->endDate)) {
            if ($currentDate->isWeekday()) {
                $workdays++;
            }
            $currentDate->addDay();
        }
        
        return $workdays;
    }

    public function overlapsWith(DatePeriod $other): bool
    {
        return $this->startDate->lte($other->endDate) && 
               $this->endDate->gte($other->startDate);
    }

    public function equals(DatePeriod $other): bool
    {
        return $this->startDate->eq($other->startDate) && 
               $this->endDate->eq($other->endDate);
    }

    public function __toString(): string
    {
        return $this->startDate->format('Y-m-d') . ' ~ ' . $this->endDate->format('Y-m-d');
    }
}