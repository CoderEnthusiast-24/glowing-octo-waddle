<?php
/**
 * DermAve IMS - password helpers shared by the Users page and the Forgot page,
 * and (v1.8) the user detail helpers used by the Users page.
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

/* ----------------------------------------------------------
   v1.8: user details (table user_profiles, one row per account)
   ---------------------------------------------------------- */

const PROFILE_SEXES    = ['female', 'male'];
const PROFILE_STATUSES = ['single', 'married', 'widowed', 'separated'];
const MARIKINA_BARANGAYS = [
    'Barangka', 'Calumpang', 'Concepcion Dos', 'Concepcion Uno', 'Fortune',
    'Industrial Valley Complex', 'Jesus Dela Peña', 'Malanday', 'Marikina Heights', 'Nangka',
    'Parang', 'San Roque', 'Santa Elena', 'Santo Niño', 'Tañong', 'Tumana',
];

/** column => [label, required, max length] */
function profile_fields()
{
    return [
        'employee_no'              => ['Employee number', true, 20],
        'first_name'               => ['First name', true, 50],
        'middle_name'              => ['Middle name', false, 50],
        'last_name'                => ['Last name', true, 50],
        'suffix'                   => ['Suffix', false, 10],
        'birthdate'                => ['Birthdate', true, 10],
        'sex'                      => ['Sex', true, 10],
        'civil_status'             => ['Civil status', false, 10],
        'mobile_no'                => ['Mobile number', true, 20],
        'email'                    => ['Email', false, 120],
        'street_address'           => ['Street address', true, 150],
        'barangay'                 => ['Barangay', true, 60],
        'city'                     => ['City', true, 60],
        'position'                 => ['Position', true, 60],
        'date_hired'               => ['Date hired', false, 10],
        'emergency_contact_name'   => ['Emergency contact name', false, 120],
        'emergency_contact_number' => ['Emergency contact number', false, 20],
    ];
}

/** One user's details, or null when none were entered yet. */
function user_profile_get($pdo, $userId)
{
    $stmt = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/** The name shown in the header and logs (users.full_name). */
function profile_full_name(array $p)
{
    return implode(' ', array_filter([$p['first_name'], $p['middle_name'], $p['last_name'], $p['suffix']]));
}

/**
 * Check + clean the details form.
 * Returns [column => value or null, list of problems].
 */
function profile_validate(array $in)
{
    $data   = [];
    $errors = [];

    foreach (profile_fields() as $col => [$label, $required, $max]) {
        $v = trim((string) ($in[$col] ?? ''));
        if ($required && $v === '') {
            $errors[] = "$label is required.";
        } elseif (mb_strlen($v) > $max) {
            $errors[] = "$label must be $max characters or less.";
        }
        $data[$col] = $v === '' ? null : $v;
    }

    foreach (['birthdate' => 'Birthdate', 'date_hired' => 'Date hired'] as $col => $label) {
        if ($data[$col] !== null) {
            $d = DateTime::createFromFormat('Y-m-d', $data[$col]);
            if (!$d || $d->format('Y-m-d') !== $data[$col]) {
                $errors[] = "$label is not a valid date.";
            }
        }
    }
    if ($data['birthdate'] !== null && $data['birthdate'] >= date('Y-m-d')) {
        $errors[] = 'Birthdate must be in the past.';
    }
    if ($data['sex'] !== null && !in_array($data['sex'], PROFILE_SEXES, true)) {
        $errors[] = 'Please choose a sex from the list.';
    }
    if ($data['civil_status'] !== null && !in_array($data['civil_status'], PROFILE_STATUSES, true)) {
        $errors[] = 'Please choose a civil status from the list.';
    }
    if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is not a valid address.';
    }
    foreach (['mobile_no' => 'Mobile number', 'emergency_contact_number' => 'Emergency contact number'] as $col => $label) {
        if ($data[$col] !== null && !preg_match('/^[0-9+() -]{7,20}$/', $data[$col])) {
            $errors[] = "$label can only use numbers, spaces, + - ( ), at least 7 characters.";
        }
    }
    if (mb_strlen(profile_full_name($data)) > 120) {
        $errors[] = 'The full name is too long (120 characters at most).';
    }

    return [$data, $errors];
}

/** Add or update a user's details and keep users.full_name in step. */
function user_profile_save($pdo, $userId, array $data)
{
    $cols   = array_keys(profile_fields());
    $update = implode(', ', array_map(fn($c) => "$c = ?", $cols));
    $values = array_map(fn($c) => $data[$c], $cols);

    $pdo->beginTransaction();
    try {
        if (user_profile_get($pdo, $userId)) {
            $pdo->prepare("UPDATE user_profiles SET $update WHERE user_id = ?")
                ->execute(array_merge($values, [$userId]));
        } else {
            $marks = implode(', ', array_fill(0, count($cols) + 1, '?'));
            $pdo->prepare('INSERT INTO user_profiles (user_id, ' . implode(', ', $cols) . ") VALUES ($marks)")
                ->execute(array_merge([$userId], $values));
        }
        $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?')
            ->execute([profile_full_name($data), $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}