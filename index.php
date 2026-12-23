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
        $previewDetails['totalFee'] = $feeCalculator->calculateBookingFee($selectedCourtId, $selectedStartTime, (int) $validatedHours);
    } catch (InvalidArgumentException $exception) {
        logError('Fee preview error on index.php: ' . $exception->getMessage());
        $previewError = 'Unable to calculate fee. Please choose a valid court, a full-hour start time (08:00 to 21:00), and 1 to 4 hours ending by 22:00.';
    }
}

$courtAccentMap = [
    'Badminton' => 'bg-primary bg-opacity-10 text-primary',
    'Futsal' => 'bg-success bg-opacity-10 text-success',
    'Basketball' => 'bg-warning bg-opacity-25 text-dark',
    'Sepak Takraw' => 'bg-info bg-opacity-10 text-info-emphasis',
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-dark text-white rounded-4 shadow p-4 p-lg-5 mb-5 position-relative overflow-hidden">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge rounded-pill bg-primary px-3 py-2 mb-3 fw-semibold">
                Polytechnic Sports Unit
            </span>
            <h1 class="display-6 fw-bold mb-2">CourtBook Reservation System</h1>
            <p class="text-white-50 mb-4">
                Browse court rates, estimate your session fee instantly, and manage multiple bookings in a single session.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge rounded-pill bg-white bg-opacity-10 text-white border border-light border-opacity-25 px-3 py-2 fw-normal">
                    Daily: 08:00 &ndash; 22:00
                </span>
                <span class="badge rounded-pill bg-danger bg-opacity-25 text-white border border-danger border-opacity-50 px-3 py-2 fw-normal">
                    Peak Rate: 17:00 &ndash; 22:00
                </span>
                <span class="badge rounded-pill bg-success bg-opacity-25 text-white border border-success border-opacity-50 px-3 py-2 fw-normal">
                    10% Off for 3+ Hours
                </span>
            </div>
        </div>
        <div class="col-lg-4 d-flex flex-column gap-2">
            <a href="booking_form.php" class="btn btn-primary btn-lg rounded-3 fw-semibold shadow-sm">
                Book a Court
            </a>
            <?php if (isUserLoggedIn()): ?>
                <a href="cart.php" class="btn btn-outline-light rounded-3">
                    View Booking Cart
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-light rounded-3">
                    Student Login
                </a>
            <?php endif; ?>
            <a href="#fee-estimator" class="btn btn-link text-white-50 text-decoration-none btn-sm mt-1">
                Try Quick Fee Estimator &darr;
            </a>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Sports Courts &amp; Hourly Rates</h2>
            <p class="text-muted small mb-0">Rates shown per full hour in Ringgit Malaysia (RM)</p>
        </div>
        <span class="badge bg-dark rounded-pill px-3 py-2">
            <?= count($courts) ?> Available Courts
        </span>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
        <?php foreach ($courts as $court): ?>
            <?php $typeBadgeClass = $courtAccentMap[$court['type']] ?? 'bg-secondary bg-opacity-10 text-secondary'; ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-dark rounded-2 px-2 py-1"><?= escapeOutput((string) $court['id']) ?></span>
                            <span class="badge rounded-pill px-3 py-1 <?= $typeBadgeClass ?>">
                                <?= escapeOutput((string) $court['type']) ?>
                            </span>
                        </div>
                        <h3 class="h5 fw-bold text-dark mb-3"><?= escapeOutput((string) $court['name']) ?></h3>
                        <div class="bg-body-tertiary rounded-3 p-3 mt-auto">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">Normal (08:00&ndash;17:00)</span>
                                <span class="fw-bold text-dark">RM<?= number_format((float) $court['normalRate'], 2) ?>/hr</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2">
                                <span class="small text-muted">Peak (17:00&ndash;22:00)</span>
                                <span class="fw-bold text-danger">RM<?= number_format((float) $court['peakRate'], 2) ?>/hr</span>
                            </div>
                        </div>
                        <a href="booking_form.php" class="btn btn-outline-primary btn-sm rounded-3 fw-semibold mt-3">
                            Book This Facility
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="col">
            <div class="card h-100 border-0 shadow-sm rounded-4 bg-primary text-white">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-warning text-dark rounded-pill px-3 mb-3">Booking Guide</span>
                        <h3 class="h5 fw-bold mb-3">How Fees Are Calculated</h3>
                        <ul class="small text-white text-opacity-75 ps-3 mb-3">
                            <li class="mb-2">Full hours only (<strong class="text-white">1 to 4 hours</strong>) between 08:00 and 22:00.</li>
                            <li class="mb-2">Hours from <strong class="text-white">17:00 to 22:00</strong> follow the peak rate.</li>
                            <li>Bookings of <strong class="text-white">3+ hours</strong> get <strong class="text-warning">10% off</strong>.</li>
                        </ul>
                        <div class="bg-dark bg-opacity-25 rounded-3 p-3 small">
                            <div class="fw-semibold text-warning mb-1">Example (C01, 16:00, 3 hrs)</div>
                            <div class="text-white text-opacity-75">RM10 + RM15 + RM15 = RM40.00</div>
                            <div class="fw-bold">Less 10% = RM36.00</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="fee-estimator">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold text-dark mb-0">Quick Fee Estimator</h2>
                <p class="text-muted small mb-0">Preview normal hours, peak hours, and the 3+ hour discount before booking</p>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2">Live PHP Calculator</span>
        </div>
        <div class="card-body p-4">
            <form method="get" action="index.php#fee-estimator" class="row g-3 align-items-end" novalidate>
                <input type="hidden" name="preview" value="1">
                <div class="col-md-5">
                    <label for="previewCourt" class="form-label fw-semibold small">Court</label>
                    <select id="previewCourt" name="courtId" class="form-select rounded-3">
                        <?php foreach ($courts as $court): ?>
                            <option value="<?= escapeOutput((string) $court['id']) ?>" <?= $selectedCourtId === $court['id'] ? 'selected' : '' ?>>
                                <?= escapeOutput((string) $court['id']) ?> &ndash; <?= escapeOutput((string) $court['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="previewStartTime" class="form-label fw-semibold small">Start Time (08:00&ndash;21:00)</label>
                    <input type="text" id="previewStartTime" name="startTime" list="previewTimeOptions" class="form-control rounded-3" value="<?= escapeOutput($selectedStartTime) ?>" placeholder="16:00">
                    <datalist id="previewTimeOptions">
                        <?php for ($hour = 8; $hour <= 21; $hour++): ?>
                            <?php $optionTime = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $optionTime ?>"></option>
                        <?php endfor; ?>
                    </datalist>
                </div>
                <div class="col-md-2">
                    <label for="previewHours" class="form-label fw-semibold small">Hours (1&ndash;4)</label>
                    <input type="number" id="previewHours" name="hours" class="form-control rounded-3" value="<?= escapeOutput($selectedHours) ?>">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-success rounded-3 fw-semibold">Calculate</button>
                </div>
            </form>

            <?php if ($previewError !== ''): ?>
                <div class="alert alert-danger border-0 border-start border-4 border-danger rounded-3 mt-4 mb-0">
                    <strong>Calculation Error:</strong> <?= escapeOutput($previewError) ?>
                </div>
            <?php endif; ?>

            <?php if ($previewDetails !== null): ?>
                <div class="bg-success bg-opacity-10 border border-success border-opacity-25 rounded-4 p-4 mt-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                <span class="badge bg-dark"><?= escapeOutput((string) $previewDetails['courtId']) ?></span>
                                <h3 class="h5 fw-bold text-dark mb-0"><?= escapeOutput((string) $previewDetails['courtName']) ?></h3>
                                <span class="badge bg-white text-dark border">
                                    <?= escapeOutput((string) $previewDetails['startTime']) ?> &ndash; <?= escapeOutput((string) $previewDetails['endTime']) ?>
                                    (<?= (int) $previewDetails['hours'] ?> hr<?= (int) $previewDetails['hours'] > 1 ? 's' : '' ?>)
                                </span>
                            </div>

                            <div class="small text-dark">
                                <div class="d-flex justify-content-between py-1 border-bottom border-success border-opacity-10">
                                    <span>Normal Hours (<?= (int) $previewDetails['normalHours'] ?> &times; RM<?= number_format((float) $previewDetails['normalRate'], 2) ?>)</span>
                                    <span class="fw-semibold">RM<?= number_format((float) $previewDetails['normalHours'] * (float) $previewDetails['normalRate'], 2) ?></span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom border-success border-opacity-10">
                                    <span>Peak Hours (<?= (int) $previewDetails['peakHours'] ?> &times; RM<?= number_format((float) $previewDetails['peakRate'], 2) ?>)</span>
                                    <span class="fw-semibold text-danger">RM<?= number_format((float) $previewDetails['peakHours'] * (float) $previewDetails['peakRate'], 2) ?></span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom border-success border-opacity-10">
                                    <span>Subtotal</span>
                                    <span class="fw-semibold">RM<?= number_format((float) $previewDetails['subtotal'], 2) ?></span>
                                </div>
                                <div class="d-flex justify-content-between pt-2">
                                    <span>Discount (3+ hours)</span>
                                    <?php if ($previewDetails['discountRate'] > 0): ?>
                                        <span class="badge bg-success text-white">10% (-RM<?= number_format((float) $previewDetails['discountAmount'], 2) ?>)</span>
                                    <?php else: ?>
                                        <span class="text-muted">RM0.00</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="bg-white rounded-4 p-3 shadow-sm text-center border border-success border-opacity-25">
                                <div class="small text-muted text-uppercase fw-semibold mb-1">Total Payable</div>
                                <div class="display-6 fw-bold text-success mb-2">
                                    RM<?= number_format((float) $previewDetails['totalFee'], 2) ?>
                                </div>
                                <a href="booking_form.php" class="btn btn-outline-success btn-sm rounded-3 w-100 fw-semibold">
                                    Proceed to Book
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>