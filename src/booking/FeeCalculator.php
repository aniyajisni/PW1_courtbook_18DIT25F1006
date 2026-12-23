<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT2B
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

namespace App\Booking;

use InvalidArgumentException;

class FeeCalculator
{
    private array $courts;

    public function __construct(array $courts)
    {
        $this->courts = $courts;
    }

    private function findCourtById(string $courtId): ?array
    {
        foreach ($this->courts as $court) {
            if ($court['id'] === $courtId) {
                return $court;
            }
        }

        return null;
    }

    public function calculateBookingDetails(string $courtId, string $startTime, int $hours): array
    {
        $court = $this->findCourtById(trim($courtId));
        if ($court === null) {
            throw new InvalidArgumentException("Invalid court ID: {$courtId}");
        }

        if ($hours < 1 || $hours > 4) {
            throw new InvalidArgumentException("Invalid booking hours: {$hours}. Must be between 1 and 4 hours.");
        }

        if (preg_match('/^(0[8-9]|1[0-9]|2[0-1]):00$/', $startTime) !== 1) {
            throw new InvalidArgumentException("Invalid start time: {$startTime}. Must be on the full hour between 08:00 and 21:00.");
        }

        $startHour = (int) substr($startTime, 0, 2);
        $endHour = $startHour + $hours;
        if ($endHour > 22) {
            throw new InvalidArgumentException("Booking starting at {$startTime} for {$hours} hour(s) exceeds closing time (22:00).");
        }

        $normalHours = 0;
        $peakHours = 0;
        $subtotal = 0.0;
        $normalRate = (float) $court['normalRate'];
        $peakRate = (float) $court['peakRate'];

        for ($offset = 0; $offset < $hours; $offset++) {
            $currentHour = $startHour + $offset;
            if ($currentHour >= 17 && $currentHour < 22) {
                $peakHours++;
                $subtotal += $peakRate;
            } else {
                $normalHours++;
                $subtotal += $normalRate;
            }
        }

        $discountRate = ($hours >= 3) ? 0.10 : 0.0;
        $discountAmount = round($subtotal * $discountRate, 2);
        $totalFee = round($subtotal - $discountAmount, 2);

        return [
            'courtId' => $court['id'],
            'courtName' => $court['name'],
            'courtType' => $court['type'],
            'startTime' => $startTime,
            'endTime' => sprintf('%02d:00', $endHour),
            'hours' => $hours,
            'normalHours' => $normalHours,
            'peakHours' => $peakHours,
            'normalRate' => $normalRate,
            'peakRate' => $peakRate,
            'subtotal' => round($subtotal, 2),
            'discountRate' => $discountRate,
            'discountAmount' => $discountAmount,
            'totalFee' => $totalFee,
        ];
    }

    public function calculateBookingFee(string $courtId, string $startTime, int $hours): float
    {
        $details = $this->calculateBookingDetails($courtId, $startTime, $hours);
        return (float) $details['totalFee'];
    }
}