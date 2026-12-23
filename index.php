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
require_once __DIR__ . '/data/courts.php';
require_once __DIR__ . '/src/Booking/FeeCalculator.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Available Courts';
$courtsList = getCourts();
$feeCalculator = new FeeCalculator($courtsList);

$sampleBreakdown = null;
$sampleFee = null;
$sampleError = '';

try {
    $sampleFee = $feeCalculator->calculateBookingFee('BAD-A', '16:00', 3);
    $sampleBreakdown = $feeCalculator->calculateFeeBreakdown('BAD-A', '16:00', 3);
} catch (InvalidArgumentException $exception) {
    logAppError($exception->getMessage(), 'INDEX_SAMPLE');
    $sampleError = 'Unable to calculate the sample booking fee right now.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 mb-4 bg-white rounded-3 shadow-sm border">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Welcome to CourtBook</h1>
            <p class="text-muted mb-0">
                Book polytechnic sports courts in full hours from <strong>08:00 to 22:00</strong> (1&ndash;4 hours per booking).
            </p>
        </div>
        <div>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="booking_form.php" class="btn btn-primary">Book a Court</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">Login to Book</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Court Rates</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Court Name</th>
                            <th>Type</th>
                            <th class="text-end">Normal Rate<br><small class="text-muted fw-normal">(08:00&ndash;17:00)</small></th>
                            <th class="text-end">Peak Rate<br><small class="text-muted fw-normal">(17:00&ndash;22:00)</small></th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courtsList as $court): ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars((string) $court['id'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="fw-semibold"><?= htmlspecialchars((string) $court['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $court['type'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">RM <?= number_format((float) $court['normalRate'], 2) ?>/hr</td>
                                <td class="text-end">RM <?= number_format((float) $court['peakRate'], 2) ?>/hr</td>
                                <td class="text-end">
                                    <a href="booking_form.php?court=<?= urlencode((string) $court['id']) ?>" class="btn btn-outline-primary btn-sm">
                                        Book
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Booking Rules</div>
            <div class="card-body small">
                <ul class="mb-0 ps-3">
                    <li class="mb-1">Full-hour bookings only, from <strong>08:00</strong>, ending by <strong>22:00</strong>.</li>
                    <li class="mb-1">Duration: <strong>1 to 4 hours</strong> per booking.</li>
                    <li class="mb-1">Hours from <strong>17:00 to 22:00</strong> use the peak rate.</li>
                    <li class="mb-1"><strong>10% discount</strong> automatically applies for <strong>3 hours or more</strong>.</li>
                    <li>Login is required to book courts and view the cart.</li>
                </ul>
            </div>
        </div>

        <div class="card shadow-sm border-success">
            <div class="card-header bg-success text-white fw-semibold">Sample Fee (Peak + 10% Discount)</div>
            <div class="card-body small">
                <?php if ($sampleError !== ''): ?>
                    <div class="alert alert-danger mb-0"><?= htmlspecialchars($sampleError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php elseif ($sampleBreakdown !== null && $sampleFee !== null): ?>
                    <p class="mb-2">
                        <strong><?= htmlspecialchars((string) $sampleBreakdown['courtName'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                        16:00 &ndash; 19:00 (3 hours)
                    </p>
                    <ul class="list-unstyled mb-2">
                        <li>Normal (<?= (int) $sampleBreakdown['normalHours'] ?> hr &times; RM <?= number_format((float) $sampleBreakdown['normalRate'], 2) ?>): RM <?= number_format((int) $sampleBreakdown['normalHours'] * (float) $sampleBreakdown['normalRate'], 2) ?></li>
                        <li>Peak (<?= (int) $sampleBreakdown['peakHours'] ?> hr &times; RM <?= number_format((float) $sampleBreakdown['peakRate'], 2) ?>): RM <?= number_format((int) $sampleBreakdown['peakHours'] * (float) $sampleBreakdown['peakRate'], 2) ?></li>
                        <li>Subtotal: RM <?= number_format((float) $sampleBreakdown['subtotal'], 2) ?></li>
                        <li class="text-success">Discount (10%): -RM <?= number_format((float) $sampleBreakdown['discount'], 2) ?></li>
                    </ul>
                    <div class="fs-6 fw-bold border-top pt-2">
                        Total: RM <?= number_format($sampleFee, 2) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>