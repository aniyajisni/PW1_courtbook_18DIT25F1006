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

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/data/courts.php';
require_once __DIR__ . '/src/Booking/FeeCalculator.php';

use App\Booking\FeeCalculator;

function formatEndTime(string $startTime, int $hours): string
{
    $startHour = (int) substr($startTime, 0, 2);

    return sprintf('%02d:00', $startHour + $hours);
}

$pageTitle = 'Book a Court';
$courtsList = getCourts();
$validCourtIds = array_column($courtsList, 'id');
$feeCalculator = new FeeCalculator($courtsList);

// Determine default selected court from valid query parameter or preferred_court cookie
$preferredCourt = '';
if (isset($_COOKIE[PREFERRED_COURT_COOKIE]) && is_string($_COOKIE[PREFERRED_COURT_COOKIE])) {
    $cookieCourt = trim($_COOKIE[PREFERRED_COURT_COOKIE]);
    if (in_array($cookieCourt, $validCourtIds, true)) {
        $preferredCourt = $cookieCourt;
    }
}

$queryCourtRaw = filter_input(INPUT_GET, 'court', FILTER_UNSAFE_RAW);
$queryCourt = is_string($queryCourtRaw) ? trim($queryCourtRaw) : '';
$initialCourtId = in_array($queryCourt, $validCourtIds, true) ? $queryCourt : $preferredCourt;

$formData = [
    'courtId'     => $initialCourtId,
    'bookingDate' => date('Y-m-d'),
    'startTime'   => '16:00',
    'hours'       => '1',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawCourtId = filter_input(INPUT_POST, 'courtId', FILTER_UNSAFE_RAW);
    $rawDate = filter_input(INPUT_POST, 'bookingDate', FILTER_UNSAFE_RAW);
    $rawStartTime = filter_input(INPUT_POST, 'startTime', FILTER_UNSAFE_RAW);
    $rawHours = filter_input(INPUT_POST, 'hours', FILTER_UNSAFE_RAW);

    $formData['courtId'] = is_string($rawCourtId) ? trim($rawCourtId) : '';
    $formData['bookingDate'] = is_string($rawDate) ? trim($rawDate) : '';
    $formData['startTime'] = is_string($rawStartTime) ? trim($rawStartTime) : '';
    $formData['hours'] = is_string($rawHours) ? trim($rawHours) : '';

    // 1. Validate court field presence
    $courtProvided = $formData['courtId'] !== '';
    if (!$courtProvided) {
        $errors[] = 'Please select a court.';
    }

    // 2. Validate booking date (must be valid Y-m-d and not in the past)
    if ($formData['bookingDate'] === '') {
        $errors[] = 'Please choose a booking date.';
    } else {
        $dateObject = DateTimeImmutable::createFromFormat('Y-m-d', $formData['bookingDate']);
        $isRealDate = $dateObject instanceof DateTimeImmutable
            && $dateObject->format('Y-m-d') === $formData['bookingDate'];

        if (!$isRealDate) {
            $errors[] = 'Please enter a valid booking date (YYYY-MM-DD).';
        } elseif ($formData['bookingDate'] < date('Y-m-d')) {
            $errors[] = 'Booking date cannot be in the past.';
        }
    }

    // 3. Validate start time format using filter_var()
    $startTimeValidFormat = false;
    if ($formData['startTime'] === '') {
        $errors[] = 'Please select a start time.';
    } else {
        $validatedTime = filter_var(
            $formData['startTime'],
            FILTER_VALIDATE_REGEXP,
            ['options' => ['regexp' => '/^([01]\d|2[0-3]):00$/']]
        );
        if ($validatedTime === false) {
            $errors[] = 'Start time must be in full-hour format (e.g., 08:00 to 21:00).';
        } else {
            $startTimeValidFormat = true;
            $startHour = (int) substr($formData['startTime'], 0, 2);
            if ($startHour < 8 || $startHour >= 22) {
                $errors[] = 'Start time must be between 08:00 and 21:00.';
                $startTimeValidFormat = false;
            }
        }
    }

    // 4. Validate hours as an integer using filter_input()
    $hoursInt = filter_input(INPUT_POST, 'hours', FILTER_VALIDATE_INT);
    $hoursIsInt = ($hoursInt !== false && $hoursInt !== null);
    if (!$hoursIsInt) {
        $errors[] = 'Number of hours must be a whole number between 1 and 4.';
    }

    // 5. Compute fee using FeeCalculator (throws InvalidArgumentException for invalid courtId / hours / end time)
    $feeBreakdown = null;
    if ($courtProvided && $hoursIsInt && $startTimeValidFormat) {
        try {
            $feeBreakdown = $feeCalculator->calculateFeeBreakdown(
                $formData['courtId'],
                $formData['startTime'],
                (int) $hoursInt
            );
        } catch (InvalidArgumentException $exception) {
            logAppError($exception->getMessage(), 'BOOKING_VALIDATION');

            $errorDetail = $exception->getMessage();
            if (str_contains($errorDetail, 'court ID')) {
                $errors[] = 'The selected court (' . $formData['courtId'] . ') is invalid. Please choose a listed court.';
            } elseif (str_contains($errorDetail, 'duration')) {
                $errors[] = 'Number of hours must be between 1 and 4 hours.';
            } else {
                $errors[] = 'Every booking must start from 08:00 and end by 22:00.';
            }
        }
    } elseif ($courtProvided && !$hoursIsInt && !in_array($formData['courtId'], $validCourtIds, true)) {
        // Ensure tampered court IDs are still caught and logged even if other fields are invalid
        try {
            $feeCalculator->calculateBookingFee($formData['courtId'], '08:00', 1);
        } catch (InvalidArgumentException $exception) {
            logAppError($exception->getMessage(), 'BOOKING_COURT_ID');
            $errors[] = 'The selected court (' . $formData['courtId'] . ') is invalid. Please choose a listed court.';
        }
    } elseif ($hoursIsInt && ((int) $hoursInt < 1 || (int) $hoursInt > 4)) {
        // Ensure out-of-range hours are still caught and logged even if court/date had errors
        $fallbackCourt = in_array($formData['courtId'], $validCourtIds, true) ? $formData['courtId'] : $validCourtIds[0];
        try {
            $feeCalculator->calculateBookingFee($fallbackCourt, '08:00', (int) $hoursInt);
        } catch (InvalidArgumentException $exception) {
            logAppError($exception->getMessage(), 'BOOKING_HOURS');
            $errors[] = 'Number of hours must be between 1 and 4 hours.';
        }
    }

    // 6. Save valid booking to $_SESSION['cart'] and store preferred_court cookie
    if (empty($errors) && $feeBreakdown !== null) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $_SESSION['cart'][] = [
            'bookingId'   => bin2hex(random_bytes(8)),
            'courtId'     => $feeBreakdown['courtId'],
            'courtName'   => $feeBreakdown['courtName'],
            'courtType'   => $feeBreakdown['courtType'],
            'bookingDate' => $formData['bookingDate'],
            'startTime'   => $formData['startTime'],
            'endTime'     => formatEndTime($formData['startTime'], (int) $hoursInt),
            'hours'       => (int) $hoursInt,
            'normalHours' => $feeBreakdown['normalHours'],
            'peakHours'   => $feeBreakdown['peakHours'],
            'normalRate'  => $feeBreakdown['normalRate'],
            'peakRate'    => $feeBreakdown['peakRate'],
            'subtotal'    => $feeBreakdown['subtotal'],
            'discount'    => $feeBreakdown['discount'],
            'totalFee'    => $feeBreakdown['totalFee'],
        ];

        setcookie(PREFERRED_COURT_COOKIE, $feeBreakdown['courtId'], [
            'expires'  => time() + PREFERRED_COURT_LIFETIME,
            'path'     => '/',
            'secure'   => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        header('Location: cart.php?status=added');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h1 class="h5 fw-bold mb-0">Book a Court</h1>
                <?php if ($preferredCourt !== ''): ?>
                    <span class="badge bg-info text-dark">
                        Preferred court remembered: <?= htmlspecialchars($preferredCourt, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong class="d-block mb-1">Please fix the following error(s):</strong>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="booking_form.php" novalidate>
                    <div class="mb-3">
                        <label for="courtId" class="form-label">Court</label>
                        <select class="form-select" id="courtId" name="courtId">
                            <option value="">-- Select a court --</option>
                            <?php foreach ($courtsList as $court): ?>
                                <?php $courtId = (string) $court['id']; ?>
                                <option
                                    value="<?= htmlspecialchars($courtId, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $formData['courtId'] === $courtId ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars((string) $court['name'], ENT_QUOTES, 'UTF-8') ?>
                                    (Normal: RM <?= number_format((float) $court['normalRate'], 2) ?>,
                                    Peak: RM <?= number_format((float) $court['peakRate'], 2) ?>/hr)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="bookingDate" class="form-label">Date</label>
                            <input
                                type="date"
                                class="form-control"
                                id="bookingDate"
                                name="bookingDate"
                                value="<?= htmlspecialchars($formData['bookingDate'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="startTime" class="form-label">Start Time</label>
                            <select class="form-select" id="startTime" name="startTime">
                                <option value="">-- Select --</option>
                                <?php for ($hour = 8; $hour <= 21; $hour++): ?>
                                    <?php $timeOption = sprintf('%02d:00', $hour); ?>
                                    <option
                                        value="<?= htmlspecialchars($timeOption, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $formData['startTime'] === $timeOption ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($timeOption, ENT_QUOTES, 'UTF-8') ?>
                                        <?= $hour >= 17 ? '(Peak)' : '(Normal)' ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="hours" class="form-label">Number of Hours</label>
                            <input
                                type="number"
                                class="form-control"
                                id="hours"
                                name="hours"
                                value="<?= htmlspecialchars($formData['hours'], ENT_QUOTES, 'UTF-8') ?>"
                                min="1"
                                max="4"
                                step="1"
                            >
                            <div class="form-text">1&ndash;4 hours (10% off for 3+ hrs).</div>
                        </div>
                    </div>

                    <div class="alert alert-light border small mb-4">
                        <strong>Rate Reminder:</strong> Normal rate applies from 08:00&ndash;17:00. Peak rate applies from 17:00&ndash;22:00. Every booking must end by 22:00.
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-secondary">Back to Courts</a>
                        <button type="submit" class="btn btn-primary">Add Booking to Cart</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>