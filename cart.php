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

$pageTitle = 'Booking Cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = filter_input(INPUT_POST, 'csrfToken', FILTER_UNSAFE_RAW);
    $removeId = trim((string) filter_input(INPUT_POST, 'removeId', FILTER_UNSAFE_RAW));

    if (verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null) && $removeId !== '') {
        $_SESSION['cart'] = array_values(array_filter(
            $_SESSION['cart'],
            static function (array $item) use ($removeId): bool {
                return ($item['id'] ?? '') !== $removeId;
            }
        ));

        header('Location: cart.php?removed=1');
        exit;
    }
}

$cartItems = $_SESSION['cart'];
$totalFee = 0.0;
foreach ($cartItems as $item) {
    $totalFee += (float) $item['fee'];
}

$csrfToken = generateCsrfToken();
$addedNotice = filter_input(INPUT_GET, 'added', FILTER_UNSAFE_RAW) === '1';
$removedNotice = filter_input(INPUT_GET, 'removed', FILTER_UNSAFE_RAW) === '1';

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0">Your Booking Cart</h1>
    <a href="booking_form.php" class="btn btn-primary btn-sm">+ Add Another Booking</a>
</div>

<?php if ($addedNotice): ?>
    <div class="alert alert-success">Booking added to your cart successfully.</div>
<?php endif; ?>

<?php if ($removedNotice): ?>
    <div class="alert alert-info">Booking removed from your cart.</div>
<?php endif; ?>

<?php if (empty($cartItems)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-3">Your booking cart is currently empty.</p>
            <a href="booking_form.php" class="btn btn-primary">Book Your First Court</a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Court</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Hours Breakdown</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Fee</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <div class="fw-semibold"><?= escapeOutput((string) $item['courtName']) ?></div>
                                    <div class="small text-muted">
                                        <?= escapeOutput((string) $item['courtId']) ?> &middot; <?= escapeOutput((string) $item['courtType']) ?>
                                    </div>
                                </td>
                                <td><?= escapeOutput((string) $item['bookingDate']) ?></td>
                                <td><?= escapeOutput((string) $item['startTime']) ?> &ndash; <?= escapeOutput((string) $item['endTime']) ?></td>
                                <td class="small">
                                    <?= (int) $item['hours'] ?> hr(s)<br>
                                    <span class="badge bg-secondary"><?= (int) $item['normalHours'] ?> Normal</span>
                                    <span class="badge bg-danger"><?= (int) $item['peakHours'] ?> Peak</span>
                                </td>
                                <td class="text-end">
                                    <?php if ((float) $item['discountAmount'] > 0): ?>
                                        <span class="text-success small fw-semibold">
                                            10% (-RM<?= number_format((float) $item['discountAmount'], 2) ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold">RM<?= number_format((float) $item['fee'], 2) ?></td>
                                <td class="text-center">
                                    <form method="post" action="cart.php" class="d-inline">
                                        <input type="hidden" name="csrfToken" value="<?= escapeOutput($csrfToken) ?>">
                                        <input type="hidden" name="removeId" value="<?= escapeOutput((string) $item['id']) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="6" class="text-end fs-5">Total Fee:</th>
                            <th class="text-end fs-5 text-primary">RM<?= number_format($totalFee, 2) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>