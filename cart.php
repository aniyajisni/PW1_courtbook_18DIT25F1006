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

function calculateCartTotal(array $cart): float
{
    $totalFee = 0.0;
    foreach ($cart as $item) {
        if (is_array($item)) {
            $totalFee += (float) ($item['totalFee'] ?? 0.0);
        }
    }

    return round($totalFee, 2);
}

$pageTitle = 'Booking Cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawRemoveId = filter_input(INPUT_POST, 'bookingId', FILTER_UNSAFE_RAW);
    $bookingIdToRemove = is_string($rawRemoveId) ? trim($rawRemoveId) : '';

    if ($bookingIdToRemove !== '') {
        $beforeCount = count($_SESSION['cart']);
        $_SESSION['cart'] = array_values(array_filter(
            $_SESSION['cart'],
            static fn (array $item): bool => ($item['bookingId'] ?? '') !== $bookingIdToRemove
        ));

        if (count($_SESSION['cart']) < $beforeCount) {
            header('Location: cart.php?status=removed');
            exit;
        }
    }
}

$status = (string) (filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW) ?? '');
$cartItems = $_SESSION['cart'];
$totalFee = calculateCartTotal($cartItems);
$preferredCourt = isset($_COOKIE[PREFERRED_COURT_COOKIE]) && is_string($_COOKIE[PREFERRED_COURT_COOKIE])
    ? $_COOKIE[PREFERRED_COURT_COOKIE]
    : '';

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Your Booking Cart</h1>
        <?php if ($preferredCourt !== ''): ?>
            <small class="text-muted">
                Saved preferred court cookie: <strong><?= htmlspecialchars($preferredCourt, ENT_QUOTES, 'UTF-8') ?></strong>
            </small>
        <?php endif; ?>
    </div>
    <a href="booking_form.php" class="btn btn-primary btn-sm">+ Add Another Booking</a>
</div>

<?php if ($status === 'added'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Booking added to your cart successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php elseif ($status === 'removed'): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        Selected booking has been removed from your cart.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (empty($cartItems)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-3">Your cart is currently empty.</p>
            <a href="booking_form.php" class="btn btn-primary">Book Your First Court</a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Court</th>
                        <th>Date</th>
                        <th>Time Slot</th>
                        <th>Fee Breakdown</th>
                        <th class="text-end">Fee (RM)</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $index => $item): ?>
                        <tr>
                            <td><?= (int) $index + 1 ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars((string) ($item['courtName'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= htmlspecialchars((string) ($item['courtType'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) ($item['courtId'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</small>
                            </td>
                            <td><?= htmlspecialchars((string) ($item['bookingDate'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars((string) ($item['startTime'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                &ndash;
                                <?= htmlspecialchars((string) ($item['endTime'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <br>
                                <small class="text-muted"><?= (int) ($item['hours'] ?? 0) ?> hour(s)</small>
                            </td>
                            <td class="small">
                                <?php if ((int) ($item['normalHours'] ?? 0) > 0): ?>
                                    <div>Normal: <?= (int) $item['normalHours'] ?> hr &times; RM <?= number_format((float) $item['normalRate'], 2) ?></div>
                                <?php endif; ?>
                                <?php if ((int) ($item['peakHours'] ?? 0) > 0): ?>
                                    <div>Peak: <?= (int) $item['peakHours'] ?> hr &times; RM <?= number_format((float) $item['peakRate'], 2) ?></div>
                                <?php endif; ?>
                                <?php if ((float) ($item['discount'] ?? 0.0) > 0): ?>
                                    <div class="text-success fw-semibold">
                                        Discount (10%): -RM <?= number_format((float) $item['discount'], 2) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold">
                                <?= number_format((float) ($item['totalFee'] ?? 0.0), 2) ?>
                            </td>
                            <td class="text-end">
                                <form method="post" action="cart.php" class="d-inline">
                                    <input
                                        type="hidden"
                                        name="bookingId"
                                        value="<?= htmlspecialchars((string) ($item['bookingId'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="5" class="text-end fs-5">Total Fee:</th>
                        <th class="text-end fs-5 text-primary">RM <?= number_format($totalFee, 2) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>