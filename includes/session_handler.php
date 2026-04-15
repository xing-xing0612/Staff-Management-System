<?php
// Session handler for secure session management

// Configure session settings for security
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
    
    // Regenerate session ID periodically to prevent fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        // Recreate session if it's been more than 30 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

/**
 * Validates the current session for security
 * @param bool $isAdmin Whether the page requires admin privileges
 * @return bool True if session is valid, false otherwise
 */
function validateSession($isAdmin = false) {
    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
        return false;
    }
    
    // Check if session is expired (1 hour timeout)
    if (time() - $_SESSION['login_time'] > 3600) {
        return false;
    }
    
    // If admin access is required, check role
    if ($isAdmin && $_SESSION['role'] !== 'admin') {
        return false;
    }
    
    return true;
}

/**
 * Destroys the current session securely
 */
function destroySecureSession() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete the session cookie if it exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}
?>