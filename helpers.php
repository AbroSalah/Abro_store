<?php
// helpers.php: CSRF helpers and common utilities
function ensure_session() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function csrf_token() {
    ensure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf($token) {
    ensure_session();
    return (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token));
}

function is_admin() {
    ensure_session();
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function require_login() {
    ensure_session();
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Generate a secure token (hex)
function generate_token($len = 32) {
    return bin2hex(random_bytes($len/2));
}

// Mail helper with fallback to file logging for development
function send_mail($to, $subject, $body, $from = null) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    if ($from) {
        $headers .= "From: " . $from . "\r\n";
    }
    
    // Try to send with PHP mail() function
    $sent = @mail($to, $subject, $body, $headers);
    
    // If mail fails or not configured, log to file for development
    if (!$sent) {
        $log_file = __DIR__ . '/logs/emails.log';
        @mkdir(__DIR__ . '/logs', 0755, true);
        
        $log_entry = sprintf(
            "[%s] To: %s\nSubject: %s\nBody:\n%s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body,
            str_repeat('-', 80)
        );
        
        @file_put_contents($log_file, $log_entry, FILE_APPEND);
    }
    
    return true; // Always return true so password reset flow continues
}

// Build absolute URL for email links
function base_url() {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return $proto . '://' . $host . $path;
}

// Check if a column exists in a table
function db_has_column($conn, $table, $column) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    if ($res && mysqli_num_rows($res) > 0) return true;
    return false;
}
?>