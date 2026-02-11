<?php
session_start();
include 'db.php';
include 'helpers.php';

$token = isset($_GET['token']) ? $_GET['token'] : (isset($_POST['token']) ? $_POST['token'] : '');
$msg = '';
$showForm = true;
// Ensure password reset columns exist
if (!db_has_column($conn, 'users', 'password_reset_token') || !db_has_column($conn, 'users', 'password_reset_expires')) {
    $msg = 'Password reset is not enabled on this installation. Run safe_migrate.php to enable it.';
    $showForm = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
    } else {
        $password = $_POST['password'];
        $token = $_POST['token'];
        if (strlen($password) < 6) {
            $msg = 'Password must be at least 6 characters.';
        } else {
            if ($stmt = mysqli_prepare($conn, "SELECT id, username, email, password_reset_expires FROM users WHERE password_reset_token = ? LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 's', $token);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $uid, $username, $email, $expires);
                if (mysqli_stmt_fetch($stmt)) {
                    mysqli_stmt_close($stmt);
                    if ($expires === null || strtotime($expires) < time()) {
                        $msg = 'Token expired or invalid.';
                        $showForm = false;
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        if ($upd = mysqli_prepare($conn, "UPDATE users SET password = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?")) {
                            mysqli_stmt_bind_param($upd, 'si', $hash, $uid);
                            if (mysqli_stmt_execute($upd)) {
                                // Send password change confirmation email
                                send_password_changed_email($email, $username);
                                
                                $msg = 'Password updated successfully. You may <a href="login.php">login</a>.';
                                $showForm = false;
                            } else {
                                $msg = 'Database error.';
                            }
                            mysqli_stmt_close($upd);
                        }
                    }
                } else {
                    $msg = 'Invalid token.';
                    $showForm = false;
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
    <title>Reset Password - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h2>Set New Password</h2>
        <?php if (!empty($msg)) echo '<p style="color:green;">' . $msg . '</p>'; ?>

        <?php if ($showForm): ?>
        <form method="POST" action="reset_password.php">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="password" name="password" placeholder="New password" required><br>
            <button type="submit">Update Password</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>