<?php
/**
 * DermAve IMS - password helpers shared by the Users page and the Forgot page.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';   // v1.5: for closing a user's sessions

/**
 * Check a new password and its confirmation.
 * Returns a list of problems (an empty list means the password is fine).
 */
function password_problems($password, $confirm)
{
    if ($password === '') {
        return ['Please enter a new password.'];
    }

    $errors = [];
    if (strlen($password) < MIN_PASSWORD_LENGTH) {
        $errors[] = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }
    return $errors;
}

/**
 * Save a new password for a user.
 *
 * v2: only a bcrypt hash is stored (users.password_hash), never the password.
 * A reset also clears any login lockout so the person can sign in right away.
 *
 * v1.5: a reset also signs the user out everywhere (their open sessions are
 * closed with the reason "password_reset"). Pass $keepSessionHash (from
 * session_hash_id()) to keep one session open, e.g. an administrator who is
 * changing their own password.
 */
function user_set_password($pdo, $userId, $password, $keepSessionHash = null)
{
    $stmt = $pdo->prepare(
        'UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?'
    );
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);

    session_close_user_sessions($pdo, (int) $userId, 'password_reset', $keepSessionHash);
}