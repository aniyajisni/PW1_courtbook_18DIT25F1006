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

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/src/Booking/FeeCalculator.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Book a Court';
$courts = require __DIR__ . '/data/courts.php';
$feeCalculator = new FeeCalculator($courts);

$validCourtIds = array_column($courts, 'id');
$errors = [];
$fieldErrors = [];

$courtId = '';
$preferredCookie = filter_input(INPUT_COOKIE, PREFERRED_COURT_COOKIE, FILTER_UNSAFE_RAW);
$hasValidPreferredCookie = is_string($preferredCookie) && in_array($preferredCookie, $validCourtIds, true);
if ($hasValidPreferredCookie) {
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
        $fieldErrors['courtId'] = true;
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
        $fieldErrors['bookingDate'] = true;
    } else {
        [$year, $month, $day] = array_map('intval', explode('-', $bookingDate));
        if (!checkdate($month, $day, $year)) {
            $errors[] = 'The booking date entered is not a real calendar date.';
            $fieldErrors['bookingDate'] = true;
        } elseif ($bookingDate < date('Y-m-d')) {
            $errors[] = 'Booking date cannot be in the past.';
            $fieldErrors['bookingDate'] = true;
        }
    }

    $validTimeFormat = filter_var($startTime, FILTER_VALIDATE_REGEXP, [
        'options' => ['regexp' => '/^(0[8-9]|1[0-9]|2[0-1]):00$/'],
    ]);
    if ($startTime === '' || $validTimeFormat === false) {
        $errors[] = 'Start time must be on the full hour between 08:00 and 21:00 (e.g., 16:00).';
        $fieldErrors['startTime'] = true;
    }

    $validatedHours = filter_var($hours, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4],
    ]);
    if ($hours === '' || $validatedHours === false) {
        $errors[] = 'Number of hours must be a whole number between 1 and 4.';
        $fieldErrors['hours'] = true;
        try {
            throw new InvalidArgumentException("Invalid booking hours submitted: {$hours}");
        } catch (InvalidArgumentException $exception) {
            logError('booking_form.php validation error: ' . $exception->getMessage());
        }
    }

    if ($validTimeFormat !== false && $validatedHours !== false) {
        $startHour = (int) substr($startTime, 0, 2);
        if (($startHour + (int) $validatedHours) > 22) {
            $errors[] = 'Every booking must end by 22:00. Please choose an earlier start time or fewer hours.';
            $fieldErrors['startTime'] = true;
            $fieldErrors['hours'] = true;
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

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Book a Sports Court</h1>
        <p class="text-muted small mb-0">Fill in your preferred court, date, start time, and duration</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-3 px-3">&larr; Back to Courts</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 border-top border-4 border-primary shadow-sm rounded-4">
            <div class="card-body p-4 p-lg-5">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 border-start border-4 border-danger rounded-3 mb-4">
                        <div class="fw-bold mb-1">Please fix the following error(s):</div>
                        <ul class="mb-0 small ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= escapeOutput($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="booking_form.php" novalidate>
                    <input type="hidden" name="csrfToken" value="<?= escapeOutput($csrfToken) ?>">

                    <div class="mb-4">
                        <label for="courtId" class="form-label fw-semibold small">Select Court</label>
                        <select
                            id="courtId"
                            name="courtId"
                            class="form-select form-select-lg rounded-3 fs-6 <?= isset($fieldErrors['courtId']) ? 'is-invalid' : '' ?>"
                        >
                            <option value="">-- Choose a Court --</option>
                            <?php foreach ($courts as $court): ?>
                                <option value="<?= escapeOutput((string) $court['id']) ?>" <?= $courtId === $court['id'] ? 'selected' : '' ?>>
                                    <?= escapeOutput((string) $court['id']) ?> &ndash; <?= escapeOutput((string) $court['name']) ?>
                                    (Normal: RM<?= number_format((float) $court['normalRate'], 2) ?>/hr, Peak: RM<?= number_format((float) $court['peakRate'], 2) ?>/hr)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($hasValidPreferredCookie): ?>
                            <div class="form-text mt-2">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3 py-1 fw-normal">
                                    Auto-selected from your preferred court cookie: <strong><?= escapeOutput($preferredCookie) ?></strong>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="bookingDate" class="form-label fw-semibold small">Booking Date</label>
                            <input
                                type="date"
                                id="bookingDate"
                                name="bookingDate"
                                class="form-control form-control-lg rounded-3 fs-6 <?= isset($fieldErrors['bookingDate']) ? 'is-invalid' : '' ?>"
                                value="<?= escapeOutput($bookingDate) ?>"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="startTime" class="form-label fw-semibold small">Start Time (08:00&ndash;21:00)</label>
                            <input
                                type="text"
                                id="startTime"
                                name="startTime"
                                list="startTimeOptions"
                                class="form-control form-control-lg rounded-3 fs-6 <?= isset($fieldErrors['startTime']) ? 'is-invalid' : '' ?>"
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
                            <label for="hours" class="form-label fw-semibold small">Number of Hours (1&ndash;4)</label>
                            <input
                                type="number"
                                id="hours"
                                name="hours"
                                class="form-control form-control-lg rounded-3 fs-6 <?= isset($fieldErrors['hours']) ? 'is-invalid' : '' ?>"
                                value="<?= escapeOutput($hours) ?>"
                            >
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 pt-3 border-top">
                        <a href="cart.php" class="btn btn-outline-secondary rounded-3 px-4">View Cart</a>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Add Booking to Cart</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h2 class="h6 fw-bold text-dark mb-0">Booking Rules</h2>
            </div>
            <div class="card-body p-4 small">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Operating Hours</span>
                    <span class="fw-semibold">08:00 &ndash; 22:00</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Duration Allowed</span>
                    <span class="fw-semibold">1 to 4 full hours</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Peak Period</span>
                    <span class="fw-semibold text-danger">17:00 &ndash; 22:00</span>
                </div>
                <div class="d-flex justify-content-between pt-2">
                    <span class="text-muted">Multi-hour Discount</span>
                    <span class="fw-semibold text-success">10% off (3+ hrs)</span>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h2 class="h6 fw-bold text-dark mb-0">Quick Rate Reference</h2>
            </div>
            <div class="list-group list-group-flush small">
                <?php foreach ($courts as $court): ?>
                    <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold text-dark"><?= escapeOutput((string) $court['name']) ?></div>
                            <span class="text-muted"><?= escapeOutput((string) $court['id']) ?> &middot; <?= escapeOutput((string) $court['type']) ?></span>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold">RM<?= number_format((float) $court['normalRate'], 2) ?></div>
                            <div class="text-danger">Peak RM<?= number_format((float) $court['peakRate'], 2) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>