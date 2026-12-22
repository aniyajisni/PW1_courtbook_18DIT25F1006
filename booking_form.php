<?php
/*
 * Full Name: NUR ANIYA BT JISNI
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT4B 
 * Track & Group: SW4_G1
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/src/Booking/FeeCalculator.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Book a Court';
$courts = require __DIR__ . '/data/courts.php';
$feeCalculator = new FeeCalculator($courts);

$validCourtIds = array_column($courts, 'id');
$errors = [];

$courtId = '';
$preferredCookie = filter_input(INPUT_COOKIE, PREFERRED_COURT_COOKIE, FILTER_UNSAFE_RAW);
if (is_string($preferredCookie) && in_array($preferredCookie, $validCourtIds, true)) {
    $courtId = $preferredCookie;
}

$bookingDate = date('Y-m-d');
$startTime = '16:00';
$hours = '3';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = filter_input(INPUT_POST, 'csrfToken', FILTER_UNSAFE_RAW);
    $courtId = trim((string) filter_input(INPUT_POST, 'courtId', FILTER_UNSAFE_RAW));
    $bookingDate = trim((string) filter_input(INPUT_POST, 'bookingDate', FILTER_UNSAFE_RAW));
    $startTime = trim((string) filter_input(INPUT_POST, 'startTime', FILTER_UNSAFE_RAW));
    $hours = trim((string) filter_input(INPUT_POST, 'hours', FILTER_UNSAFE_RAW));

    if (!verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
        $errors[] = 'Invalid request token. Please refresh the page and submit again.';
    }

    if ($courtId === '' || !in_array($courtId, $validCourtIds, true)) {
        $errors[] = 'Please select a valid court from the list.';
        try {
            throw new InvalidArgumentException("Invalid court selection submitted: {$courtId}");
        } catch (InvalidArgumentException $exception) {
            logError('booking_form.php validation error: ' . $exception->getMessage());
        }
    }

    $validDateFormat = filter_var($bookingDate, FILTER_VALIDATE_REGEXP, [
        'options' => ['regexp' => '/^\d{4}-\d{2}-\d{2}$/'],
    ]);
    if ($bookingDate === '' || $validDateFormat === false) {
        $errors[] = 'Please enter a valid booking date (YYYY-MM-DD).';
    } else {
        [$year, $month, $day] = array_map('intval', explode('-', $bookingDate));
        if (!checkdate($month, $day, $year)) {
            $errors[] = 'The booking date entered is not a real calendar date.';
        } elseif ($bookingDate < date('Y-m-d')) {
            $errors[] = 'Booking date cannot be in the past.';
        }
    }

    $validTimeFormat = filter_var($startTime, FILTER_VALIDATE_REGEXP, [
        'options' => ['regexp' => '/^(0[8-9]|1[0-9]|2[0-1]):00$/'],
    ]);
    if ($startTime === '' || $validTimeFormat === false) {
        $errors[] = 'Start time must be on the full hour between 08:00 and 21:00 (e.g., 16:00).';
    }

    $validatedHours = filter_var($hours, FILTER_VALIDATE_INT);
    if ($hours === '' || $validatedHours === false || $validatedHours < 1 || $validatedHours > 4) {
        $errors[] = 'Number of hours must be a whole number between 1 and 4.';
        try {
            throw new InvalidArgumentException("Invalid booking hours submitted: {$hours}");
        } catch (InvalidArgumentException $exception) {
            logError('booking_form.php validation error: ' . $exception->getMessage());
        }
    }

    if ($validTimeFormat !== false && $validatedHours !== false && $validatedHours >= 1 && $validatedHours <= 4) {
        $startHour = (int) substr($startTime, 0, 2);
        if (($startHour + (int) $validatedHours) > 22) {
            $errors[] = 'Every booking must end by 22:00. Please choose an earlier start time or fewer hours.';
        }
    }

    if (empty($errors)) {
        try {
            $details = $feeCalculator->calculateBookingDetails($courtId, $startTime, (int) $validatedHours);
            $calculatedFee = $feeCalculator->calculateBookingFee($courtId, $startTime, (int) $validatedHours);

            if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            $_SESSION['cart'][] = [
                'id' => bin2hex(random_bytes(8)),
                'courtId' => $details['courtId'],
                'courtName' => $details['courtName'],
                'courtType' => $details['courtType'],
                'bookingDate' => $bookingDate,
                'startTime' => $details['startTime'],
                'endTime' => $details['endTime'],
                'hours' => $details['hours'],
                'normalHours' => $details['normalHours'],
                'peakHours' => $details['peakHours'],
                'subtotal' => $details['subtotal'],
                'discountAmount' => $details['discountAmount'],
                'fee' => $calculatedFee,
            ];

            setcookie(PREFERRED_COURT_COOKIE, $courtId, [
                'expires' => time() + COOKIE_LIFETIME_SECONDS,
                'path' => '/',
                'domain' => '',
                'secure' => isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            header('Location: cart.php?added=1');
            exit;
        } catch (InvalidArgumentException $exception) {
            logError('Booking calculation error in booking_form.php: ' . $exception->getMessage());
            $errors[] = 'Sorry, we could not calculate the fee for that booking. Please check your entries and try again.';
        }
    }
}

$csrfToken = generateCsrfToken();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h1 class="h5 mb-0">Book a Sports Court</h1>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong class="d-block mb-1">Please fix the following error(s):</strong>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= escapeOutput($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="booking_form.php" novalidate>
                    <input type="hidden" name="csrfToken" value="<?= escapeOutput($csrfToken) ?>">

                    <div class="mb-3">
                        <label for="courtId" class="form-label">Court</label>
                        <select id="courtId" name="courtId" class="form-select">
                            <option value="">-- Select a Court --</option>
                            <?php foreach ($courts as $court): ?>
                                <option value="<?= escapeOutput((string) $court['id']) ?>" <?= $courtId === $court['id'] ? 'selected' : '' ?>>
                                    <?= escapeOutput((string) $court['id']) ?> &ndash; <?= escapeOutput((string) $court['name']) ?>
                                    (Normal: RM<?= number_format((float) $court['normalRate'], 2) ?>/hr,
                                    Peak: RM<?= number_format((float) $court['peakRate'], 2) ?>/hr)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (is_string($preferredCookie) && in_array($preferredCookie, $validCourtIds, true)): ?>
                            <div class="form-text">
                                Preferred court loaded from your last booking: <strong><?= escapeOutput($preferredCookie) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="bookingDate" class="form-label">Booking Date</label>
                            <input
                                type="date"
                                id="bookingDate"
                                name="bookingDate"
                                class="form-control"
                                value="<?= escapeOutput($bookingDate) ?>"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="startTime" class="form-label">Start Time (08:00&ndash;21:00)</label>
                            <input
                                type="text"
                                id="startTime"
                                name="startTime"
                                list="startTimeOptions"
                                class="form-control"
                                value="<?= escapeOutput($startTime) ?>"
                                placeholder="e.g. 16:00"
                            >
                            <datalist id="startTimeOptions">
                                <?php for ($hour = 8; $hour <= 21; $hour++): ?>
                                    <?php $optionValue = sprintf('%02d:00', $hour); ?>
                                    <option value="<?= $optionValue ?>"></option>
                                <?php endfor; ?>
                            </datalist>
                        </div>

                        <div class="col-md-4">
                            <label for="hours" class="form-label">Number of Hours (1&ndash;4)</label>
                            <input
                                type="number"
                                id="hours"
                                name="hours"
                                class="form-control"
                                value="<?= escapeOutput($hours) ?>"
                            >
                        </div>
                    </div>

                    <div class="alert alert-light border small mt-3">
                        <strong>Booking Rules:</strong> Full hours only (1&ndash;4 hrs), between 08:00 and 22:00.
                        Hours from 17:00&ndash;22:00 are charged at peak rate. Bookings of 3 hours or more get 10% off.
                    </div>

                    <div class="d-flex justify-content-between mt-3">
                        <a href="cart.php" class="btn btn-outline-secondary">View Cart</a>
                        <button type="submit" class="btn btn-primary">Add Booking to Cart</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>