<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: [Your Registration Number]
 * Class: [Your Class]
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

namespace App\Booking;

use InvalidArgumentException;

class FeeCalculator
{
    private const OPENING_HOUR = 8;
    private const CLOSING_HOUR = 22;
    private const PEAK_START_HOUR = 17;
    private const MIN_HOURS = 1;
    private const MAX_HOURS = 4;
    private const DISCOUNT_MIN_HOURS = 3;
    private const DISCOUNT_RATE = 0.10;

    private array $courts;

    public function __construct(array $courts)
    {
        $this->courts = $courts;
    }

    public function calculateBookingFee(string $courtId, string $startTime, int $hours): float
    {
        $details = $this->computeFeeDetails($courtId, $startTime, $hours);

        return $details['totalFee'];
    }

    public function calculateFeeBreakdown(string $courtId, string $startTime, int $hours): array
    {
        return $this->computeFeeDetails($courtId, $startTime, $hours);
    }

    private function findCourtById(string $courtId): ?array
    {
        foreach ($this->courts as $court) {
            if (is_array($court) && ($court['id'] ?? '') === $courtId) {
                return $court;
            }
        }

        return null;
    }

    private function computeFeeDetails(string $courtId, string $startTime, int $hours): array
    {
        $court = $this->findCourtById($courtId);
        if ($court === null) {
            throw new InvalidArgumentException("Invalid court ID provided: {$courtId}");
        }

        if ($hours < self::MIN_HOURS || $hours > self::MAX_HOURS) {
            throw new InvalidArgumentException(
                "Invalid booking duration: {$hours} hour(s). Allowed range is 1 to 4 hours."
            );
        }

        if (preg_match('/^([01]\d|2[0-3]):00$/', $startTime, $matches) !== 1) {
            throw new InvalidArgumentException(
                "Invalid start time format: {$startTime}. Must be full hour (HH:00)."
            );
        }

        $startHour = (int) $matches[1];
        $endHour = $startHour + $hours;

        if ($startHour < self::OPENING_HOUR || $startHour >= self::CLOSING_HOUR) {
            throw new InvalidArgumentException(
                "Start time {$startTime} is outside operating hours (08:00 to 22:00)."
            );
        }

        if ($endHour > self::CLOSING_HOUR) {
            throw new InvalidArgumentException(
                sprintf(
                    'Booking from %s for %d hour(s) ends at %02d:00, past the 22:00 limit.',
                    $startTime,
                    $hours,
                    $endHour
                )
            );
        }

        $normalRate = (float) $court['normalRate'];
        $peakRate = (float) $court['peakRate'];
        $normalHours = 0;
        $peakHours = 0;
        $subtotal = 0.0;

        for ($hourOffset = 0; $hourOffset < $hours; $hourOffset++) {
            $currentHour = $startHour + $hourOffset;
            if ($currentHour >= self::PEAK_START_HOUR && $currentHour < self::CLOSING_HOUR) {
                $peakHours++;
                $subtotal += $peakRate;
            } else {
                $normalHours++;
                $subtotal += $normalRate;
            }
        }

        $discount = 0.0;
        if ($hours >= self::DISCOUNT_MIN_HOURS) {
            $discount = round($subtotal * self::DISCOUNT_RATE, 2);
        }

        $totalFee = round($subtotal - $discount, 2);

        return [
            'courtId'     => (string) $court['id'],
            'courtName'   => (string) $court['name'],
            'courtType'   => (string) $court['type'],
            'normalRate'  => $normalRate,
            'peakRate'    => $peakRate,
            'normalHours' => $normalHours,
            'peakHours'   => $peakHours,
            'subtotal'    => round($subtotal, 2),
            'discount'    => $discount,
            'totalFee'    => $totalFee,
        ];
    }
}