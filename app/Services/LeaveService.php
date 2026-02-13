<?php

namespace App\Services;

use App\Models\Leave;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    protected array $holidays = [
        '2026-01-01', 
        '2026-02-14', 
        '2026-04-09', 
        '2026-05-01', 
        '2026-06-12', 
        '2026-08-21', 
        '2026-11-01', 
        '2026-11-30', 
        '2026-12-25', 
        '2026-12-30', 
    ];

    public function createLeave(array $data): Leave
    {
        return DB::transaction(function () use ($data) {
            //Overlapping date validation
            $overlap = Leave::where('user_id', $data['user_id'])
                ->where(function ($q) use ($data) {
                    $q->whereBetween('start_date', [$data['start_date'], $data['end_date']])
                        ->orWhereBetween('end_date', [$data['start_date'], $data['end_date']]);
                })->exists();

            if ($overlap) {
                throw new \Exception("Leave dates overlap with existing leave.");
            }

            $days = $this->calculateLeaveDays($data['start_date'], $data['end_date']);

            return Leave::create([
                'user_id' => $data['user_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'days' => $days,
            ]);
        });
    }

    protected function calculateLeaveDays(string $start, string $end): int
    {
        $period = new \DatePeriod(
            new \DateTime($start),
            new \DateInterval('P1D'),
            (new \DateTime($end))->modify('+1 day')
        );

        $count = 0;
        //Holiday-aware deduction
        foreach ($period as $date) {
            if (!in_array($date->format('Y-m-d'), $this->holidays)) {
                $count++;
            }
        }

        return $count;
    }
}
