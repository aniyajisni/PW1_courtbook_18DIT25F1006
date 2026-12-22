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
require_once __DIR__ . '/src/Booking/FeeCalculator.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Available Courts';
$courts = require __DIR__ . '/data/courts.php';
$feeCalculator = new FeeCalculator($courts);

$previewDetails = null;
$previewError = '';
$selectedCourtId = 'C01';
$selectedStartTime = '16:00';
$selectedHours = '3';

if (filter_input(INPUT_GET, 'preview', FILTER_UNSAFE_RAW) === '1') {
    $selectedCourtId = trim((string) filter_input(INPUT_GET, 'courtId', FILTER_UNSAFE_RAW));
    $selectedStartTime = trim((string) filter_input(INPUT_GET, 'startTime', FILTER_UNSAFE_RAW));
    $selectedHours = trim((string) filter_input(INPUT_GET, 'hours', FILTER_UNSAFE_RAW));

    try {
        $validatedHours = filter_var($selectedHours, FILTER_VALIDATE_INT);
        if ($validatedHours === false) {
            throw new InvalidArgumentException("Invalid booking hours input: {$selectedHours}");
        }

        $previewDetails = $feeCalculator->calculateBookingDetails($selectedCourtId, $selectedStartTime, (int) $validatedHours);
        $previewFee = $feeCalculator->calculateBookingFee($selectedCourtId, $selectedStartTime, (int) $validatedHours);
        $previewDetails['totalFee'] = $previewFee;
    } catch (InvalidArgumentException $exception) {
        logError('Fee preview error on index.php: ' . $exception->getMessage());
        $previewError = 'Unable to calculate fee. Please choose a valid court, a start time from 08:00 to 21:00, and 1 to 4 hours ending by 22:00.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 mb-4 bg-white rounded-3 shadow-sm border">
    <h1 class="h3 fw-bold mb-2">Welcome to CourtBook</h1>
    <p class="text-muted mb-3">
        Operating hours: <strong>08:00 &ndash; 22:00</strong> (full hours, 1 to 4 hours per booking).
        Peak rate applies from <strong>17:00 to 22:00</strong>. Bookings of <strong>3 hours or more</strong> receive a <strong>10% discount</strong>.
    </p>
    <a href="booking_form.php" class="btn btn-primary">Book a Court</a>
    <?php if (!isUserLoggedIn()): ?>
        <a href="login.php" class="btn btn-outline-secondary ms-2">Student Login</a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Sports Unit Courts &amp; Rates</h2>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Court ID</th>
                        <th>Court Name</th>
                        <th>Type</th>
                        <th class="text-end">Normal Rate (08:00&ndash;17:00)</th>
                        <th class="text-end">Peak Rate (17:00&ndash;22:00)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courts as $court): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= escapeOutput((string) $court['id']) ?></span></td>
                            <td class="fw-semibold"><?= escapeOutput((string) $court['name']) ?></td>
                            <td><?= escapeOutput((string) $court['type']) ?></td>
                            <td class="text-end">RM<?= number_format((float) $court['normalRate'], 2) ?>/hr</td>
                            <td class="text-end text-danger fw-semibold">RM<?= number_format((float) $court['peakRate'], 2) ?>/hr</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h5 mb-0">Quick Fee Estimator</h2>
    </div>
    <div class="card-body">
        <form method="get" action="index.php" class="row g-3 align-items-end" novalidate>
            <input type="hidden" name="preview" value="1">
            <div class="col-md-4">
                <label for="previewCourt" class="form-label">Court</label>
                <select id="previewCourt" name="courtId" class="form-select">
                    <?php foreach ($courts as $court): ?>
                        <option value="<?= escapeOutput((string) $court['id']) ?>" <?= $selectedCourtId === $court['id'] ? 'selected' : '' ?>>
                            <?= escapeOutput((string) $court['id']) ?> &ndash; <?= escapeOutput((string) $court['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="previewStartTime" class="form-label">Start Time</label>
                <input type="text" id="previewStartTime" name="startTime" list="previewTimeOptions" class="form-control" value="<?= escapeOutput($selectedStartTime) ?>" placeholder="16:00">
                <datalist id="previewTimeOptions">
                    <?php for ($hour = 8; $hour <= 21; $hour++): ?>
                        <?php $optionTime = sprintf('%02d:00', $hour); ?>
                        <option value="<?= $optionTime ?>"></option>
                    <?php endfor; ?>
                </datalist>
            </div>
            <div class="col-md-3">
                <label for="previewHours" class="form-label">Hours (1&ndash;4)</label>
                <input type="number" id="previewHours" name="hours" class="form-control" value="<?= escapeOutput($selectedHours) ?>">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-success">Calculate Fee</button>
            </div>
        </form>

        <?php if ($previewError !== ''): ?>
            <div class="alert alert-danger mt-3 mb-0">
                <?= escapeOutput($previewError) ?>
            </div>
        <?php endif; ?>

        <?php if ($previewDetails !== null): ?>
            <div class="alert alert-success mt-3 mb-0">
                <h3 class="h6 fw-bold mb-2">
                    Estimated Fee: <?= escapeOutput((string) $previewDetails['courtName']) ?>
                    (<?= escapeOutput((string) $previewDetails['startTime']) ?> &ndash; <?= escapeOutput((string) $previewDetails['endTime']) ?>)
                </h3>
                <ul class="mb-2 small">
                    <li>Normal Hours: <?= (int) $previewDetails['normalHours'] ?> hr(s) &times; RM<?= number_format((float) $previewDetails['normalRate'], 2) ?></li>
                    <li>Peak Hours (17:00&ndash;22:00): <?= (int) $previewDetails['peakHours'] ?> hr(s) &times; RM<?= number_format((float) $previewDetails['peakRate'], 2) ?></li>
                    <li>Subtotal: RM<?= number_format((float) $previewDetails['subtotal'], 2) ?></li>
                    <li>
                        Discount (3+ hours):
                        <?php if ($previewDetails['discountRate'] > 0): ?>
                            <span class="text-success fw-semibold">10% (-RM<?= number_format((float) $previewDetails['discountAmount'], 2) ?>)</span>
                        <?php else: ?>
                            RM0.00
                        <?php endif; ?>
                    </li>
                </ul>
                <div class="fs-5 fw-bold">
                    Total Payable: RM<?= number_format((float) $previewDetails['totalFee'], 2) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>