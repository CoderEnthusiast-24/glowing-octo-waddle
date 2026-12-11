<?php
/**
 * DermAve IMS - Users (administrators only): view accounts and user details, reset
 * passwords, see login history and sign out a user's sessions.
 * Accounts themselves are still created in phpMyAdmin.
 *
 * Click "View details" on a row   -> that person's details open, with an Edit / Add button.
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
$detailsId    = (int) ($_GET['details'] ?? 0);   // show a user's details
$editId       = (int) ($_GET['edit'] ?? 0);      // show the details form
$formData     = null;                            // what was typed, when saving fails
$formErrors   = [];

// Is the user_profiles table there? (sql/user_profiles.sql)
$hasProfiles = false;
if ($pdo) {
    try {
        $pdo->query('SELECT 1 FROM user_profiles LIMIT 1');
        $hasProfiles = true;
    } catch (PDOException $e) {
        // not imported yet: the rest of the page still works
    }
}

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
    } elseif ($action === 'profile' && $hasProfiles) {
        /* ---------- save user details ---------- */
        $editId = (int) ($_POST['id'] ?? 0);
        [$formData, $formErrors] = profile_validate($_POST);

        $stmt = $pdo->prepare('SELECT id, username FROM users WHERE id = ?');
        $stmt->execute([$editId]);
        $target = $stmt->fetch();

        if (!csrf_verify()) {
            $formErrors = ['Your form expired. Please try again.'];
        } elseif (!$target) {
            $error  = 'That user no longer exists.';
            $editId = 0;
        } elseif (!$formErrors) {
            try {
                user_profile_save($pdo, (int) $target['id'], $formData);
                $_SESSION['users_flash'] = 'Saved the details of ' . $target['username'] . '.';
                header('Location: users.php?details=' . (int) $target['id']);
                exit;
            } catch (PDOException $e) {
                $formErrors = [(int) ($e->errorInfo[1] ?? 0) === 1062
                    ? 'That employee number is already used by another person.'
                    : 'The details could not be saved.'];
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
    // Accounts without details show their full name under "First name"
    $names = $hasProfiles
        ? 'COALESCE(p.first_name, u.full_name) AS first_name, p.last_name'
        : 'u.full_name AS first_name, NULL AS last_name';
    $join  = $hasProfiles ? 'LEFT JOIN user_profiles p ON p.user_id = u.id' : '';
    $users = $pdo->query(
        "SELECT u.id, u.username, u.full_name, r.name AS role, u.status, u.last_login, $names
         FROM users u
         JOIN roles r ON r.id = u.role_id
         $join
         ORDER BY r.name, u.username"
    )->fetchAll();
}

// The account whose forms should be showing (if any)
$resetUser    = null;
$sessionsUser = null;
$detailsUser  = null;
$editUser     = null;
foreach ($users as $u) {
    if ((int) $u['id'] === $resetId) {
        $resetUser = $u;
    }
    if ((int) $u['id'] === $sessionsId) {
        $sessionsUser = $u;
    }
    if ($hasProfiles && (int) $u['id'] === $detailsId) {
        $detailsUser = $u;
    }
    if ($hasProfiles && (int) $u['id'] === $editId) {
        $editUser = $u;
    }
}

// Details of the chosen user
$profile = null;
if ($detailsUser || $editUser) {
    $profile = user_profile_get($pdo, ($editUser ?: $detailsUser)['id']);
}
if ($editUser && $formData === null) {
    $formData = $profile ?? ['city' => 'Marikina City'];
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

/** One input of the details form. */
function profile_input(string $col, ?array $values, string $type = 'text', string $extra = ''): string
{
    [$label, $required, $max] = profile_fields()[$col];
    return '<label>' . $label . ($required ? ' *' : '')
         . '<input type="' . $type . '" name="' . $col . '" value="' . htmlspecialchars((string) ($values[$col] ?? '')) . '"'
         . ($type === 'date' ? '' : ' maxlength="' . $max . '"')
         . ($required ? ' required' : '') . ' ' . $extra . '></label>';
}

/** One dropdown of the details form. */
function profile_select(string $col, array $options, ?array $values): string
{
    [$label, $required] = profile_fields()[$col];
    $html = '<label>' . $label . ($required ? ' *' : '')
          . '<select name="' . $col . '"' . ($required ? ' required' : '') . '><option value="">—</option>';
    foreach ($options as $o) {
        $html .= '<option value="' . $o . '"' . (($values[$col] ?? '') === $o ? ' selected' : '') . '>' . ucfirst($o) . '</option>';
    }
    return $html . '</select></label>';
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
    <?php if ($pdo && !$hasProfiles): ?>
      <div class="alert">User details are turned off. Import <code>sql/user_profiles.sql</code> in phpMyAdmin.</div>
    <?php endif; ?>

    <?php if ($detailsUser && !$editUser): ?>
      <div class="modal">
        <a class="modal__backdrop" href="users.php" aria-label="Close"></a>
        <div class="modal__card modal__card--wide">
          <h2>Details of <?= htmlspecialchars($detailsUser['full_name']) ?></h2>
          <p class="muted small" style="margin-bottom:14px">
            <?= htmlspecialchars($detailsUser['username']) ?> &middot; <?= htmlspecialchars(ucfirst($detailsUser['role'])) ?> &middot; <?= htmlspecialchars(ucfirst($detailsUser['status'])) ?>
          </p>
          <?php if ($profile): ?>
            <dl class="modal__grid">
              <?php foreach (profile_fields() as $col => [$label]): ?>
                <?php
                  $v = (string) ($profile[$col] ?? '');
                  if ($v !== '' && ($col === 'birthdate' || $col === 'date_hired')) {
                      $v = date('M d, Y', strtotime($v));
                  } elseif ($col === 'sex' || $col === 'civil_status') {
                      $v = ucfirst($v);
                  }
                ?>
                <div style="margin-bottom:12px">
                  <dt class="muted small"><?= $label ?></dt>
                  <dd><?= htmlspecialchars($v !== '' ? $v : '—') ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>
          <?php else: ?>
            <p>No details have been entered for this account yet.</p>
          <?php endif; ?>
          <div class="form-actions">
            <a href="users.php" class="btn btn--ghost">Close</a>
            <a href="users.php?edit=<?= (int) $detailsUser['id'] ?>" class="btn btn--primary"><?= $profile ? 'Edit details' : 'Add details' ?></a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($editUser): ?>
      <div class="modal">
        <div class="modal__backdrop"></div>
        <div class="modal__card modal__card--wide">
          <h2><?= $profile ? 'Edit' : 'Add' ?> details for <?= htmlspecialchars($editUser['username']) ?></h2>
          <?php if ($formErrors): ?>
            <div class="alert"><?= htmlspecialchars(implode(' ', $formErrors)) ?></div>
          <?php endif; ?>
          <form method="POST" action="users.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>">
            <div class="modal__grid">
              <?= profile_input('first_name', $formData) ?>
              <?= profile_input('last_name', $formData) ?>
              <?= profile_input('middle_name', $formData) ?>
              <?= profile_input('suffix', $formData) ?>
              <?= profile_input('birthdate', $formData, 'date') ?>
              <?= profile_select('sex', PROFILE_SEXES, $formData) ?>
              <?= profile_select('civil_status', PROFILE_STATUSES, $formData) ?>
              <?= profile_input('mobile_no', $formData, 'tel') ?>
              <?= profile_input('email', $formData, 'email') ?>
              <?= profile_input('street_address', $formData) ?>
              <?= profile_input('barangay', $formData, 'text', 'list="barangays"') ?>
              <?= profile_input('city', $formData) ?>
              <?= profile_input('employee_no', $formData) ?>
              <?= profile_input('position', $formData) ?>
              <?= profile_input('date_hired', $formData, 'date') ?>
              <span></span>
              <?= profile_input('emergency_contact_name', $formData) ?>
              <?= profile_input('emergency_contact_number', $formData, 'tel') ?>
            </div>
            <datalist id="barangays">
              <?php foreach (MARIKINA_BARANGAYS as $b): ?>
                <option value="<?= htmlspecialchars($b) ?>"></option>
              <?php endforeach; ?>
            </datalist>
            <div class="form-actions">
              <a href="users.php?details=<?= (int) $editUser['id'] ?>" class="btn btn--ghost">Cancel</a>
              <button type="submit" class="btn btn--primary">Save details</button>
            </div>
          </form>
        </div>
      </div>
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
            <th>First name</th>
            <th>Last name</th>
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
              <td><strong><?= htmlspecialchars($u['first_name']) ?></strong></td>
              <td><strong><?= htmlspecialchars($u['last_name'] ?? '—') ?></strong></td>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td><?= htmlspecialchars(ucfirst($u['role'])) ?></td>
              <td><span class="badge badge--<?= $u['status'] === 'active' ? 'ok' : 'expired' ?>"><?= htmlspecialchars(ucfirst($u['status'])) ?></span></td>
              <td><?= $u['last_login'] ? htmlspecialchars(date('M d, Y g:i A', strtotime($u['last_login']))) : '—' ?></td>
              <td class="nowrap">
                <?php if ($hasProfiles): ?>
                  <a href="users.php?details=<?= (int) $u['id'] ?>" class="btn btn--ghost">View details</a>
                <?php endif; ?>
                <a href="users.php?reset=<?= (int) $u['id'] ?>" class="btn btn--ghost">Reset password</a>
                <a href="<?= htmlspecialchars(users_link(['sessions' => (int) $u['id'], 'history' => $historyLimit === 10 ? 10 : null])) ?>" class="btn btn--ghost">Sessions</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="7">No users found.</td></tr>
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