<?php
session_start();
include 'db.php';
include 'helpers.php';
$msg = '';
$reset_enabled = db_has_column($conn, 'users', 'password_reset_token') && db_has_column($conn, 'users', 'password_reset_expires');
if (!$reset_enabled) {
    $msg = 'Password reset is not enabled on this installation. Run safe_migrate.php to enable it.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
    } else {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Invalid email.';
        } else {
            if ($stmt = mysqli_prepare($conn, "SELECT id, username FROM users WHERE email = ? LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 's', $email);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $uid, $uname);
                if (mysqli_stmt_fetch($stmt)) {
                    mysqli_stmt_close($stmt);
                    $token = generate_token(32);
                    $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
                    if ($upd = mysqli_prepare($conn, "UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?")) {
                        mysqli_stmt_bind_param($upd, 'ssi', $token, $expires, $uid);
                        if (mysqli_stmt_execute($upd)) {
                            $resetUrl = base_url() . '/reset_password.php?token=' . urlencode($token);
                            $subject = 'Password reset for ABRO STORE';
                            $body = '<p>Hi ' . htmlspecialchars($uname) . ',</p>' .
                                    '<p>We received a request to reset your password. Click the link below to reset it (valid for 1 hour):</p>' .
                                    '<p><a href="' . $resetUrl . '">Reset your password</a></p>' .
                                    '<p>If you did not request a reset, ignore this email.</p>';
                            $from = 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                            send_mail($email, $subject, $body, $from);
                            $msg = 'Password reset email sent if the address exists.';
                        } else {
                            $msg = 'Database error.';
                        }
                        mysqli_stmt_close($upd);
                    }
                } else {
                    $msg = 'Password reset email sent if the address exists.'; // Do not reveal existence
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Forgot Password - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h2>Reset Password</h2>
        <form method="POST" action="forgot_password.php">
            <?php echo csrf_input(); ?>
            <input type="email" name="email" placeholder="Your email" required><br>
            <button type="submit">Send Reset Email</button>
        </form>
        <?php if (!empty($msg)) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>
    </div>
</body>
</html>