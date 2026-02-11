<?php 
session_start(); 
include 'db.php';
include 'helpers.php'; 
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h2>Login</h2>
        <?php if (isset($_GET['registered']) && $_GET['registered'] == 1) { echo '<p style="color:green;">Registration successful! Check your email for the verification link.</p>'; } ?>
        <form action="login.php" method="POST">
            <?php echo csrf_input(); ?>
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit" name="login">Login</button>
        </form>
        <p style="margin-top:8px;"><a href="forgot_password.php">Forgot password?</a></p>

        <?php
        if (isset($_POST['login'])) {
            // CSRF check
            if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
                echo "<p style='color:red;'>Invalid CSRF token.</p>";
            } else {
                $user_in = trim($_POST['username']);
                $pass = $_POST['password'];

                // basic validation
                if (strlen($user_in) < 3 || strlen($user_in) > 50) {
                    echo "<p style='color:red;'>Invalid username length.</p>";
                } elseif (strlen($pass) < 6) {
                    echo "<p style='color:red;'>Password must be at least 6 characters.</p>";
                } else {
                    if ($stmt = mysqli_prepare($conn, "SELECT id, username, password, is_admin FROM users WHERE username = ? LIMIT 1")) {
                        mysqli_stmt_bind_param($stmt, 's', $user_in);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_store_result($stmt);
                        if (mysqli_stmt_num_rows($stmt) === 1) {
                            mysqli_stmt_bind_result($stmt, $id, $username, $hash, $is_admin);
                            mysqli_stmt_fetch($stmt);
                            if (password_verify($pass, $hash)) {
                                session_regenerate_id(true);
                                $_SESSION['user_id'] = $id;
                                $_SESSION['username'] = $username;
                                $_SESSION['is_admin'] = (!empty($is_admin) && $is_admin) ? 1 : 0;
                                echo "<p style='color:green;'>Login successful! Redirecting...</p>";
                                header("Location: index.php");
                                exit;
                            } else {
                                echo "<p style='color:red;'>Invalid password.</p>";
                            }
                        } else {
                            echo "<p style='color:red;'>User not found.</p>";
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        echo "<p style='color:red;'>Database error: " . mysqli_error($conn) . "</p>";
                    }
                }
            }
        }
        ?>
    </div>
</body>
</html>