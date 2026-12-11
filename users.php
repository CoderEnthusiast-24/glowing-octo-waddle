<?php
/**
 * DermAve IMS - Users (administrators only): view accounts, reset passwords,
 * see login history and sign out a user's sessions.
 * Accounts themselves are still created in phpMyAdmin.
 *
 * Click "Reset password" on a row -> a form appears above the table.
 * Click "Sessions" on a row       -> that user's recent sessions appear above the table,
 *                                    with a "Sign out" button on each open one.
 * "Recent logins" (below the table) shows the last 5 logins, or the last 10.
 */
require_once __DIR__ . '/includes/auth.php';
require_admin();                       // staff get an "Access denied" page
require_once __DIR__ . '/includes/users.php';

$pageTitle  = 'Users';
$activePage = 'users';

$pdo     = db();
$message = '';
$error   = '';

// Which user is being reset / inspected? (from the link, or from the submitted form)
$resetId      = (int) ($_GET['reset'] ?? 0);
$sessionsId   = (int) ($_GET['sessions'] ?? 0);
$historyLimit = (($_GET['history'] ?? '') === '10') ? 10 : 5;

// Message saved before a redirect (after signing a session out)
if (!empty($_SESSION['users_flash'])) {
    $message = $_SESSION['users_flash'];
    unset($_SESSION['users_flash']);
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'reset';

    if ($action === 'revoke') {
        /* ---------- sign out one session ---------- */
        $sessionsId = (int) ($_POST['user'] ?? 0);

        if (!csrf_verify()) {
            $error = 'Your form expired. Please try again.';
        } else {
            $st = $pdo->prepare(
                'SELECT s.id, s.session_hash, s.logged_out_at, u.username
                   FROM user_sessions s
                   JOIN users u ON u.id = s.user_id
                  WHERE s.id = ?'
            );
            $st->execute([(int) ($_POST['session_id'] ?? 0)]);
            $target = $st->fetch();

            if (!$target) {
                $error = 'That session no longer exists.';
            } elseif ($target['logged_out_at'] !== null) {
                $error = 'That session has already ended.';
            } elseif (hash_equals($target['session_hash'], session_hash_id())) {
                $error = 'That is your own current session. Use Logout to end it.';
            } else {
                $pdo->prepare("UPDATE user_sessions SET logged_out_at = ?, end_reason = 'admin_revoked'
                                WHERE id = ? AND logged_out_at IS NULL")
                    ->execute([date('Y-m-d H:i:s'), $target['id']]);
                $_SESSION['users_flash'] = 'Signed out a session of ' . $target['username'] . '.';
                header('Location: users.php?sessions=' . $sessionsId);
                exit;
            }
        }
    } else {
        /* ---------- reset a password ---------- */
        $resetId  = (int) ($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm'] ?? '';

        if (!csrf_verify()) {
            $error = 'Your form expired. Please try again.';   // keep the form open
        } else {
            $stmt = $pdo->prepare('SELECT id, username FROM users WHERE id = ?');
            $stmt->execute([$resetId]);
            $target = $stmt->fetch();

            if (!$target) {
                $error   = 'That user no longer exists.';
                $resetId = 0;
            } else {
                $problems = password_problems($password, $confirm);
                if ($problems) {
                    $error = implode(' ', $problems);      // keep the form open
                } else {
                    // Changing your own password keeps the session you are using
                    $own = (int) $target['id'] === (int) $authUser['id'];
                    user_set_password($pdo, $target['id'], $password, $own ? session_hash_id() : null);
                    $message = 'Password updated for ' . $target['username'] . '. '
                             . ($own ? 'Your other sessions were signed out.' : 'Any open sessions were signed out.');
                    $resetId = 0;                          // close the form
                }
            }
        }
    }
}

// Mark sessions that timed out without anyone noticing, so the history is accurate
if ($pdo) {
    session_close_stale($pdo);
}

// All accounts for the table (v2: the role name comes from the `roles` table)
$users = [];
if ($pdo) {
    $users = $pdo->query(
        'SELECT u.id, u.username, u.full_name, r.name AS role, u.status, u.last_login
         FROM users u
         JOIN roles r ON r.id = u.role_id
         ORDER BY r.name, u.username'
    )->fetchAll();
}

// The account whose forms should be showing (if any)
$resetUser    = null;
$sessionsUser = null;
foreach ($users as $u) {
    if ((int) $u['id'] === $resetId) {
        $resetUser = $u;
    }
    if ((int) $u['id'] === $sessionsId) {
        $sessionsUser = $u;
    }
}

// Sessions of the chosen user (latest 20)
$userSessions = [];
if ($pdo && $sessionsUser) {
    $st = $pdo->prepare(
        'SELECT id, session_hash, logged_in_at, last_activity_at, logged_out_at, end_reason
           FROM user_sessions
          WHERE user_id = ?
          ORDER BY logged_in_at DESC, id DESC
          LIMIT 20'
    );
    $st->execute([$sessionsUser['id']]);
    $userSessions = $st->fetchAll();
}

// Recent logins of everyone (5 by default, 10 when expanded)
$history = [];
if ($pdo) {
    $history = $pdo->query(
        'SELECT s.id, s.session_hash, s.logged_in_at, s.last_activity_at, s.logged_out_at, s.end_reason,
                u.username, u.full_name, u.status, r.name AS role
           FROM user_sessions s
           JOIN users u ON u.id = s.user_id
           JOIN roles r ON r.id = u.role_id
          ORDER BY s.logged_in_at DESC, s.id DESC
          LIMIT ' . (int) $historyLimit
    )->fetchAll();
}
$ownHash = session_hash_id();

/* ----------------------------------------------------------
   Small helpers for this page
   ---------------------------------------------------------- */

/** [css class, label] for a session row. */
function login_status(array $s): array
{
    if ($s['logged_out_at'] === null) {
        return ['soon', 'Active'];
    }
    $labels = [
        'logout'           => ['ok',      'Signed out'],
        'idle_timeout'     => ['ok',      'Idle timeout'],
        'absolute_timeout' => ['ok',      'Time limit reached'],
        'password_reset'   => ['expired', 'Password reset'],
        'account_disabled' => ['expired', 'Account disabled'],
        'admin_revoked'    => ['expired', 'Ended by admin'],
    ];
    return $labels[$s['end_reason']] ?? ['ok', 'Ended'];
}

/** Date + time for the tables, or an em dash when empty. */
function users_dt(?string $d): string
{
    $ts = $d ? strtotime($d) : false;
    return $ts ? date('M d, Y g:i A', $ts) : '—';
}

/** users.php link that keeps the page's options (null / 0 / '' values are left out). */
function users_link(array $params = []): string
{
    $q = array_filter($params, fn($v) => $v !== null && $v !== '' && $v !== 0);
    return 'users.php' . ($q ? '?' . http_build_query($q) : '');
}

require_once __DIR__ . '/includes/header.php';
?>

  <main class="content">
    <h1>Users</h1>
    <p class="subtitle">Login accounts &mdash; administrators can reset passwords and review logins here</p>

    <?php if ($message): ?>
      <div class="alert alert--success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($resetUser): ?>
      <article class="panel" style="max-width:420px; margin-bottom:24px;">
        <div class="panel__head">
          <h2>Reset password for <?= htmlspecialchars($resetUser['username']) ?></h2>
        </div>

        <form method="POST" action="users.php">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $resetUser['id'] ?>">

          <div class="form-group">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
          </div>

          <div class="form-group">
            <label for="confirm">Confirm new password</label>
            <input type="password" id="confirm" name="confirm" autocomplete="new-password" required>
          </div>

          <p class="muted small">Use at least <?= (int) MIN_PASSWORD_LENGTH ?> characters. Saving signs this user out of all open sessions.</p>

          <div class="form-actions">
            <a href="users.php" class="btn btn--ghost">Cancel</a>
            <button type="submit" class="btn btn--primary">Save password</button>
          </div>
        </form>
      </article>
    <?php endif; ?>

    <?php if ($sessionsUser): ?>
      <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px;">
        <h2 class="section-title" style="margin:0">Sessions of <?= htmlspecialchars($sessionsUser['username']) ?> (latest 20)</h2>
        <a href="<?= htmlspecialchars(users_link(['history' => $historyLimit === 10 ? 10 : null])) ?>" class="btn btn--ghost">Close</a>
      </div>
      <div class="table-wrap" style="margin-bottom:24px;">
        <table class="table table--fit">
          <thead>
            <tr>
              <th>Logged in</th>
              <th>Last activity</th>
              <th>Ended</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userSessions as $s): ?>
              <?php
                [$cls, $label] = login_status($s);
                $isOwn = hash_equals($s['session_hash'], $ownHash);
              ?>
              <tr>
                <td class="nowrap"><?= htmlspecialchars(users_dt($s['logged_in_at'])) ?></td>
                <td class="nowrap"><?= htmlspecialchars(users_dt($s['last_activity_at'])) ?></td>
                <td class="nowrap"><?= htmlspecialchars(users_dt($s['logged_out_at'])) ?></td>
                <td><span class="badge badge--<?= $cls ?>"><?= htmlspecialchars($label) ?></span></td>
                <td>
                  <?php if ($s['logged_out_at'] === null && $isOwn): ?>
                    <span class="muted small">This is your session</span>
                  <?php elseif ($s['logged_out_at'] === null): ?>
                    <form method="POST" action="users.php" style="display:inline"
                          onsubmit="return confirm('Sign out this session?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="revoke">
                      <input type="hidden" name="session_id" value="<?= (int) $s['id'] ?>">
                      <input type="hidden" name="user" value="<?= (int) $sessionsUser['id'] ?>">
                      <button type="submit" class="btn btn--ghost">Sign out</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$userSessions): ?>
              <tr><td colspan="5">No sessions recorded for this user yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="table-wrap">
      <table class="table table--fit">
        <thead>
          <tr>
            <th>Full name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th>Last login</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td><?= htmlspecialchars(ucfirst($u['role'])) ?></td>
              <td><span class="badge badge--<?= $u['status'] === 'active' ? 'ok' : 'expired' ?>"><?= htmlspecialchars(ucfirst($u['status'])) ?></span></td>
              <td><?= $u['last_login'] ? htmlspecialchars(date('M d, Y g:i A', strtotime($u['last_login']))) : '—' ?></td>
              <td class="nowrap">
                <a href="users.php?reset=<?= (int) $u['id'] ?>" class="btn btn--ghost">Reset password</a>
                <a href="<?= htmlspecialchars(users_link(['sessions' => (int) $u['id'], 'history' => $historyLimit === 10 ? 10 : null])) ?>" class="btn btn--ghost">Sessions</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="6">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Login history: last 5 by default, expandable to 10 -->
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:32px; margin-bottom:12px;">
      <h2 class="section-title" style="margin:0">Recent logins (last <?= (int) $historyLimit ?>)</h2>
      <a href="<?= htmlspecialchars(users_link(['history' => $historyLimit === 5 ? 10 : null, 'sessions' => $sessionsId ?: null])) ?>" class="btn btn--ghost">
        <?= $historyLimit === 5 ? 'Show last 10' : 'Show last 5' ?>
      </a>
    </div>
    <div class="table-wrap">
      <table class="table table--fit">
        <thead>
          <tr>
            <th>Full name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Account</th>
            <th>Logged in</th>
            <th>Session</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history as $h): ?>
            <?php [$cls, $label] = login_status($h); ?>
            <tr>
              <td><strong><?= htmlspecialchars($h['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($h['username']) ?></td>
              <td><?= htmlspecialchars(ucfirst($h['role'])) ?></td>
              <td><span class="badge badge--<?= $h['status'] === 'active' ? 'ok' : 'expired' ?>"><?= htmlspecialchars(ucfirst($h['status'])) ?></span></td>
              <td class="nowrap"><?= htmlspecialchars(users_dt($h['logged_in_at'])) ?></td>
              <td>
                <span class="badge badge--<?= $cls ?>"><?= htmlspecialchars($label) ?></span>
                <?php if (hash_equals($h['session_hash'], $ownHash)): ?>
                  <span class="muted small">(this session)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$history): ?>
            <tr><td colspan="6">No logins recorded yet. History starts from the v1.5 update.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>