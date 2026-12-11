<?php
/**
 * DermAve IMS - session helpers (hardened, v1.5: sessions are also recorded
 * in the `user_sessions` table).
 *
 *   app_session_start()   starts the session with a safe cookie
 *   session_login($id)    call right after a successful password check
 *   app_session_end($why) logs out: closes the record, clears data, destroys the session, deletes the cookie
 *   auth_user()           the logged-in user (array) or null; enforces the timeouts
 *                         and checks that the session's record is still open
 *   no_cache_headers()    stops the browser keeping a copy of the page (Back button)
 *   csrf_token()          the session's CSRF token
 *   csrf_field()          a ready-made hidden <input> for forms
 *   csrf_verify()         true if the submitted token matches
 *
 * Session records (table user_sessions, see sql/user_sessions.sql):
 *   session_hash_id()             SHA-256 of the current session id (the id itself is never stored)
 *   session_close_current()       close the current session's record with a reason
 *   session_close_user_sessions() close all (or all but one) open sessions of a user
 *   session_close_stale()         close records of sessions that timed out without anyone noticing
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

date_default_timezone_set('Asia/Manila');

/* ------------------------------------------------------------------
 * Session lifecycle
 * ----------------------------------------------------------------*/

function app_session_start()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

    ini_set('session.use_strict_mode', '1');   // refuse session ids the server did not create
    ini_set('session.use_only_cookies', '1');  // never accept a session id from the URL

    session_name(SESSION_COOKIE_NAME);
    session_set_cookie_params([
        'lifetime' => 0,          // gone when the browser closes
        'path'     => '/',
        'secure'   => $https,     // only sent over HTTPS when the site uses HTTPS
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',      // not sent with cross-site POSTs
    ]);
    session_start();
}

/** Remember that the last session ended because of a timeout (so login can say so). */
function session_expired_flag($set = null)
{
    static $flag = false;
    if ($set !== null) {
        $flag = (bool) $set;
    }
    return $flag;
}

/* ------------------------------------------------------------------
 * Session records (user_sessions)
 * ----------------------------------------------------------------*/

/** SHA-256 of the current session id. The id itself is never saved. */
function session_hash_id(): string
{
    return hash('sha256', session_id());
}

/** Close the current session's record (does nothing if it is already closed). */
function session_close_current(PDO $pdo, string $reason): void
{
    $pdo->prepare('UPDATE user_sessions SET logged_out_at = ?, end_reason = ?
                    WHERE session_hash = ? AND logged_out_at IS NULL')
        ->execute([date('Y-m-d H:i:s'), $reason, session_hash_id()]);
}

/**
 * Close every open session of a user (e.g. after a password reset).
 * $keepHash leaves one session open (the one making the change).
 *
 * @return int  how many sessions were closed
 */
function session_close_user_sessions(PDO $pdo, int $userId, string $reason, ?string $keepHash = null): int
{
    $sql    = 'UPDATE user_sessions SET logged_out_at = ?, end_reason = ?
                WHERE user_id = ? AND logged_out_at IS NULL';
    $params = [date('Y-m-d H:i:s'), $reason, $userId];
    if ($keepHash !== null) {
        $sql .= ' AND session_hash <> ?';
        $params[] = $keepHash;
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/**
 * A browser that was simply closed never sends another request, so its record
 * would stay "open" forever. This marks such records as timed out, using the
 * moment the timeout really happened. Called at login and on the Users page.
 */
function session_close_stale(PDO $pdo): void
{
    $idle = (int) SESSION_IDLE_MINUTES;
    $abs  = (int) SESSION_ABSOLUTE_HOURS;

    // idle: a small extra margin, because last activity is saved at most once a minute
    $pdo->prepare("UPDATE user_sessions
                      SET logged_out_at = DATE_ADD(last_activity_at, INTERVAL $idle MINUTE),
                          end_reason = 'idle_timeout'
                    WHERE logged_out_at IS NULL AND last_activity_at < ?")
        ->execute([date('Y-m-d H:i:s', time() - ($idle + 2) * 60)]);

    $pdo->prepare("UPDATE user_sessions
                      SET logged_out_at = DATE_ADD(logged_in_at, INTERVAL $abs HOUR),
                          end_reason = 'absolute_timeout'
                    WHERE logged_out_at IS NULL AND logged_in_at < ?")
        ->execute([date('Y-m-d H:i:s', time() - $abs * 3600)]);
}

/**
 * Log a user in. Call this once the password has been verified.
 * Gives the user a brand-new session id and a fresh CSRF token,
 * and adds a row to user_sessions.
 */
function session_login(int $userId)
{
    app_session_start();
    $pdo = db();

    // Logging in again from a session that is still open: close the old record first
    if ($pdo && !empty($_SESSION['user_id'])) {
        session_close_current($pdo, 'logout');
    }

    session_regenerate_id(true);

    $_SESSION = [];
    $_SESSION['user_id']    = $userId;
    $_SESSION['started_at'] = time();
    $_SESSION['last_seen']  = time();
    $_SESSION['db_seen']    = time();
    $_SESSION['csrf']       = bin2hex(random_bytes(32));

    if ($pdo) {
        session_close_stale($pdo);
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO user_sessions (user_id, session_hash, logged_in_at, last_activity_at)
                       VALUES (?, ?, ?, ?)')
            ->execute([$userId, session_hash_id(), $now, $now]);
    }
}

/**
 * Log out completely: the session's record, its data, the server-side session
 * and the browser cookie. $reason is saved as the record's end_reason.
 */
function app_session_end(string $reason = 'logout')
{
    app_session_start();

    // Best effort: a problem here must never stop a logout
    if (session_id() !== '') {
        $pdo = db();
        if ($pdo) {
            try {
                session_close_current($pdo, $reason);
            } catch (Throwable $e) {
                // ignore
            }
        }
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

/**
 * The logged-in user, read from the database (once per request), so a disabled
 * account stops working right away. Also enforces:
 *   - idle timeout     (SESSION_IDLE_MINUTES without a request)
 *   - absolute timeout (SESSION_ABSOLUTE_HOURS since sign-in)
 *   - the session's user_sessions record must still be open (an administrator
 *     or a password reset can close it from outside)
 *
 * Returns an array (id, username, full_name, role, status) or null.
 */
function auth_user()
{
    static $cache = null;

    app_session_start();

    if (empty($_SESSION['user_id'])) {
        $cache = null;
        return null;
    }

    // Already checked during this request
    if ($cache !== null && (int) $cache['id'] === (int) $_SESSION['user_id']) {
        return $cache;
    }

    // Timeouts. A session with no timestamps (made before this update) is treated as expired.
    $now      = time();
    $last     = (int) ($_SESSION['last_seen'] ?? 0);
    $started  = (int) ($_SESSION['started_at'] ?? 0);
    $idle     = $last === 0 || $started === 0 || $now - $last > SESSION_IDLE_MINUTES * 60;
    $absolute = $now - $started > SESSION_ABSOLUTE_HOURS * 3600;
    if ($idle || $absolute) {
        session_expired_flag(true);
        app_session_end($idle ? 'idle_timeout' : 'absolute_timeout');
        return null;
    }

    $pdo = db();
    if (!$pdo) {
        return null;
    }

    // The session's record must exist and still be open
    $rec = $pdo->prepare('SELECT id, logged_out_at FROM user_sessions WHERE session_hash = ? AND user_id = ?');
    $rec->execute([session_hash_id(), $_SESSION['user_id']]);
    $rec = $rec->fetch();
    if (!$rec || $rec['logged_out_at'] !== null) {
        session_expired_flag(true);
        app_session_end();          // record is already closed (or missing): nothing more to save
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.username, u.full_name, r.name AS role, u.status
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // Account deleted or disabled: treat as logged out
    if (!$user || $user['status'] !== 'active') {
        app_session_end('account_disabled');
        return null;
    }

    $_SESSION['last_seen'] = $now;   // activity: restart the idle clock

    // Save "last activity" in the database at most once a minute
    if ($now - (int) ($_SESSION['db_seen'] ?? 0) >= 60) {
        $pdo->prepare('UPDATE user_sessions SET last_activity_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s', $now), $rec['id']]);
        $_SESSION['db_seen'] = $now;
    }

    $cache = $user;
    return $user;
}

/* ------------------------------------------------------------------
 * Browser caching
 * ----------------------------------------------------------------*/

/** Logged-in pages must never be cached, or Back can show them after logout. */
function no_cache_headers()
{
    if (headers_sent()) {
        return;
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/* ------------------------------------------------------------------
 * CSRF
 * ----------------------------------------------------------------*/

/** The session's CSRF token (created on first use). Stored under $_SESSION['csrf']. */
function csrf_token(): string
{
    app_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden input to drop inside any <form method="POST">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** True if the submitted token (default: $_POST['csrf']) matches the session's. */
function csrf_verify($submitted = null): bool
{
    app_session_start();
    if ($submitted === null) {
        $submitted = $_POST['csrf'] ?? '';
    }
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $submitted);
}