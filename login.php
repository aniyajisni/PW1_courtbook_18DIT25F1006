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

if (isUserLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Login';
$users = require __DIR__ . '/data/users.php';

$statusParam = trim((string) filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW));
$statusMessage = '';
$statusClass = 'info';

if ($statusParam === 'timeout') {
    $statusMessage = 'Your session has expired due to 10 minutes of inactivity. Please log in again.';
    $statusClass = 'warning';
} elseif ($statusParam === 'loggedout') {
    $statusMessage = 'You have been logged out securely.';
    $statusClass = 'success';
}

if (isset($_SESSION['lockoutUntil']) && time() >= (int) $_SESSION['lockoutUntil']) {
    unset($_SESSION['lockoutUntil']);
    $_SESSION['loginAttempts'] = 0;
}

$isLockedOut = isset($_SESSION['lockoutUntil']) && time() < (int) $_SESSION['lockoutUntil'];
$remainingSeconds = $isLockedOut ? ((int) $_SESSION['lockoutUntil'] - time()) : 0;

$errorMessage = '';
$enteredEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLockedOut) {
    $submittedToken = filter_input(INPUT_POST, 'csrfToken', FILTER_UNSAFE_RAW);
    $enteredEmail = trim((string) filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
    $enteredPassword = (string) filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    if (!verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
        $errorMessage = 'Invalid request token. Please refresh the page and try again.';
    } elseif ($enteredEmail === '' || $enteredPassword === '') {
        $errorMessage = 'Please enter both your email address and password.';
    } else {
        $validEmail = filter_var($enteredEmail, FILTER_VALIDATE_EMAIL);
        $matchedUser = null;

        if ($validEmail !== false) {
            foreach ($users as $user) {
                if (strtolower($user['email']) === strtolower((string) $validEmail)) {
                    $matchedUser = $user;
                    break;
                }
            }
        }

        if ($matchedUser !== null && password_verify($enteredPassword, (string) $matchedUser['passwordHash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $matchedUser['id'],
                'name' => $matchedUser['name'],
                'email' => $matchedUser['email'],
            ];
            $_SESSION['lastActivity'] = time();
            unset($_SESSION['loginAttempts'], $_SESSION['lockoutUntil']);

            header('Location: booking_form.php');
            exit;
        }

        $attempts = ((int) ($_SESSION['loginAttempts'] ?? 0)) + 1;
        $_SESSION['loginAttempts'] = $attempts;

        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['lockoutUntil'] = time() + LOCKOUT_SECONDS;
            $isLockedOut = true;
            $remainingSeconds = LOCKOUT_SECONDS;
            logError('Login lockout triggered after 3 failed attempts.');
        } else {
            $attemptsLeft = MAX_LOGIN_ATTEMPTS - $attempts;
            $errorMessage = "Invalid email address or password. ({$attemptsLeft} attempt(s) remaining before temporary lockout.)";
        }
    }
}

$csrfToken = generateCsrfToken();
$remainingMinutes = intdiv($remainingSeconds, 60);
$remainingSecs = $remainingSeconds % 60;

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h1 class="h5 mb-0">Student Login</h1>
            </div>
            <div class="card-body p-4">
                <?php if ($statusMessage !== ''): ?>
                    <div class="alert alert-<?= escapeOutput($statusClass) ?>">
                        <?= escapeOutput($statusMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($isLockedOut): ?>
                    <div class="alert alert-danger" id="lockoutAlert">
                        <strong>Login temporarily blocked.</strong><br>
                        Too many consecutive failed login attempts. Please wait
                        <span id="countdownTimer" class="fw-bold">
                            <?= $remainingMinutes ?> minute(s) <?= $remainingSecs ?> second(s)
                        </span>
                        before trying again.
                    </div>
                <?php elseif ($errorMessage !== ''): ?>
                    <div class="alert alert-danger">
                        <?= escapeOutput($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <input type="hidden" name="csrfToken" value="<?= escapeOutput($csrfToken) ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="<?= escapeOutput($enteredEmail) ?>"
                            placeholder="student@courtbook.edu.my"
                            <?= $isLockedOut ? 'disabled' : 'required' ?>
                        >
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            <?= $isLockedOut ? 'disabled' : 'required' ?>
                        >
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary" <?= $isLockedOut ? 'disabled' : '' ?>>
                            Sign In
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($isLockedOut): ?>
<script>
    (function () {
        let remaining = <?= (int) $remainingSeconds ?>;
        const timerEl = document.getElementById('countdownTimer');
        const interval = setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                clearInterval(interval);
                window.location.href = 'login.php';
                return;
            }
            const mins = Math.floor(remaining / 60);
            const secs = remaining % 60;
            timerEl.textContent = mins + ' minute(s) ' + secs + ' second(s)';
        }, 1000);
    })();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>