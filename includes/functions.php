<?php
// includes/functions.php
// Shared helper functions. Later slices add the business functions here.

require_once __DIR__ . '/config.php';

// ---------- Output ----------

// Escape a value before printing it in HTML
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// A Font Awesome icon, for example icon('print'). It is decoration only (the text next to it
// says what it means), so screen readers skip it.
function icon(string $name): string
{
    return '<i class="fa-solid fa-' . e($name) . '" aria-hidden="true"></i>';
}

// Status label: the status word, and for the four steps of a request (Pending, For Approval, Approved,
// Released) a small progress mark of 4 segments, so the label also shows how far the request has come.
// Rejected and Cancelled have no steps. The CSS class is badge badge-for-approval.
function status_badge(string $status): string
{
    $steps = ['Pending' => 1, 'For Approval' => 2, 'Approved' => 3, 'Released' => 4];
    $class = 'badge-' . strtolower(str_replace(' ', '-', $status));

    $mark = '';
    if (isset($steps[$status])) {
        // aria-hidden: the word already says the status. The marks are filled left to right.
        $mark = '<span class="steps" data-step="' . $steps[$status] . '" aria-hidden="true">'
            . '<i></i><i></i><i></i><i></i></span>';
    }

    return '<span class="badge ' . e($class) . '">' . $mark . e($status) . '</span>';
}

// Format a number as pesos, for example: ₱1,250.00
function money($n): string
{
    return '₱' . number_format((float) $n, 2);
}

// The error message of one form field, or '' if that field has no error
function field_error(array $errors, string $name): string
{
    if (!isset($errors[$name])) {
        return '';
    }
    return '<span class="field-error">' . e($errors[$name]) . '</span>';
}

// ---------- Input ----------

// A text value sent by POST. Returns '' if it is missing or is not text.
function post_string(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

// A text value from the address (GET). Returns $default if it is missing, '' if it is not text.
function get_string(string $name, string $default = ''): string
{
    if (!isset($_GET[$name])) {
        return $default;
    }
    return is_string($_GET[$name]) ? trim($_GET[$name]) : '';
}

// Clean a TEXT value (names, addresses, remarks, search text): trim() and stripslashes().
// Output is made safe later by e(). Never use this on a password: a password must be
// kept exactly as typed, so passwords are read with post_string().
function sanitize_input(string $value): string
{
    return stripslashes(trim($value));
}

// post_string() / get_string() followed by sanitize_input(), for text fields
function post_text(string $name): string
{
    return sanitize_input(post_string($name));
}

function get_text(string $name, string $default = ''): string
{
    return sanitize_input(get_string($name, $default));
}

// ---------- Flash messages (shown once, on the next page) ----------

// $type is 'success' or 'error'
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

// Return the waiting messages and remove them
function flash_get(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- Navigation ----------

// Go to a page of this system and stop. $path starts with "/", for example '/login.php'
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// The home page of each role
function home_path(string $role): string
{
    $homes = [
        'resident' => '/resident/dashboard.php',
        'clerk'    => '/clerk/dashboard.php',
        'captain'  => '/captain/dashboard.php',
    ];
    return $homes[$role] ?? '/login.php';
}

// ---------- Accounts ----------

// The account with this email, or null. Used by log in AND by registration, so both
// look people up in the same way. Fields: user_id, full_name, password_hash, role, is_suspended.
function find_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role, is_suspended FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user === false ? null : $user;
}

// true if an account already uses this email (registration checks this before saving)
function email_exists(PDO $pdo, string $email): bool
{
    return find_user_by_email($pdo, $email) !== null;
}

// The password rule (R1): at least 8 characters, with an uppercase and a lowercase letter.
// Returns '' when the password is fine, or the message to show. register.php uses it, and
// assets/js/password-checklist.js shows the same three rules live while the person types.
function password_problem(string $password): string
{
    if ($password === '') {
        return 'Password is required.';
    }
    if (mb_strlen($password) < 8
        || !preg_match('/\p{Lu}/u', $password)
        || !preg_match('/\p{Ll}/u', $password)) {
        return 'Password must have at least 8 characters, an uppercase letter and a lowercase letter.';
    }
    return '';
}

// Create a resident account: one users row and one residents row, in ONE transaction.
// $d has: full_name, birthdate, civil_status, address, contact_no, email, password.
// The page must validate these values first.
// Throws a RuntimeException with a friendly message if the account cannot be saved.
function register_resident(PDO $pdo, array $d): void
{
    $duplicate = 'That email address is already registered. Please log in or use another email.';

    try {
        // 1. Check first if the email is already used
        if (email_exists($pdo, $d['email'])) {
            throw new RuntimeException($duplicate);
        }

        // Only the hash of the password is stored
        $hash = password_hash($d['password'], PASSWORD_DEFAULT);

        // 2. Save both rows, or none of them
        $pdo->beginTransaction();

        // The role is fixed here, so registration can never create a clerk or captain
        $stmt = $pdo->prepare(
            "INSERT INTO users (full_name, email, password_hash, role)
             VALUES (?, ?, ?, 'resident')"
        );
        $stmt->execute([$d['full_name'], $d['email'], $hash]);
        $user_id = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO residents (user_id, birthdate, civil_status, address, contact_no)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user_id,
            $d['birthdate'],
            $d['civil_status'],
            $d['address'],
            $d['contact_no'],
        ]);
        $resident_id = (int) $pdo->lastInsertId();

        // R26: the log rows are saved in the same transaction
        log_activity($pdo, $user_id, 'insert', 'users', $user_id, 'Registered a resident account');
        log_activity($pdo, $user_id, 'insert', 'residents', $resident_id, 'Saved the resident details');

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // MySQL error 1062 = duplicate value in a UNIQUE column.
        // This happens if the same email was saved just after our check.
        if (($e->errorInfo[1] ?? 0) === 1062) {
            throw new RuntimeException($duplicate);
        }

        // PDOException is also a RuntimeException, so replace it here
        // to keep raw database messages away from the user
        error_log('register_resident failed: ' . $e->getMessage());
        throw new RuntimeException('Your account could not be saved. Please try again.');
    }
}

// ---------- Requests ----------

// R8: true if the resident already has an unfinished request of this type FOR THE SAME PURPOSE.
// Another copy for a different purpose is allowed.
// The database comparison ignores upper and lower case.
function has_active_request(PDO $pdo, int $resident_id, int $type_id, string $purpose, int $except_id = 0): bool
{
    // $except_id: the request being edited (R20) must not count against itself
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM certificate_requests
         WHERE resident_id = ? AND type_id = ? AND purpose = ? AND request_id <> ?
           AND status IN ('Pending', 'For Approval', 'Approved')"
    );
    $stmt->execute([$resident_id, $type_id, $purpose, $except_id]);

    return $stmt->fetchColumn() > 0;
}

// Save a new Pending request and return its request number, for example BRG-2026-00012.
// The page must validate the type and the purpose first.
// Throws a RuntimeException with a friendly message if the request cannot be saved.
function create_request(PDO $pdo, int $resident_id, int $type_id, string $purpose, ?array $proof = null): string
{
    try {
        $pdo->beginTransaction();

        // Lock this resident's row. If two submissions arrive at the same moment,
        // the second one waits here until the first one is saved.
        $stmt = $pdo->prepare('SELECT user_id FROM residents WHERE resident_id = ? FOR UPDATE');
        $stmt->execute([$resident_id]);
        $user_id = (int) $stmt->fetchColumn();   // added_by: the resident's own user

        if (has_active_request($pdo, $resident_id, $type_id, $purpose)) {
            throw new RuntimeException(
                'You already have an open request for this certificate with the same purpose. '
                . 'If you need another copy for a different use, choose a different purpose.'
            );
        }

        // The request number needs the new id, so insert with a temporary unique number first
        $temp_no = 'TMP-' . bin2hex(random_bytes(8));

        $stmt = $pdo->prepare(
            "INSERT INTO certificate_requests
                 (request_no, resident_id, type_id, purpose, status, added_by, proof_file, proof_original)
             VALUES (?, ?, ?, ?, 'Pending', ?, ?, ?)"
        );
        $stmt->execute([
            $temp_no, $resident_id, $type_id, $purpose, $user_id,
            $proof['file'] ?? null, $proof['original'] ?? null,
        ]);
        $request_id = (int) $pdo->lastInsertId();

        // BRG-<year>-<id with at least 5 digits>
        $request_no = sprintf('BRG-%s-%05d', date('Y'), $request_id);

        $stmt = $pdo->prepare('UPDATE certificate_requests SET request_no = ? WHERE request_id = ?');
        $stmt->execute([$request_no, $request_id]);

        $stmt = $pdo->prepare('SELECT type_name FROM certificate_types WHERE type_id = ?');
        $stmt->execute([$type_id]);
        log_activity($pdo, $user_id, 'insert', 'certificate_requests', $request_id,
            "Submitted $request_no: " . $stmt->fetchColumn() . " ($purpose)" . ($proof ? ' with a proof file' : ''));

        $pdo->commit();
        return $request_no;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // The request was not saved, so the uploaded file must not stay behind
        if ($proof) {
            delete_proof_file($proof['file']);
        }
        // Hide raw database messages from the user
        if ($e instanceof PDOException) {
            error_log('create_request failed: ' . $e->getMessage());
            throw new RuntimeException('Your request could not be saved. Please try again.');
        }
        throw $e;
    }
}

// True if this request belongs to the resident account $user_id
function owns_request(PDO $pdo, int $request_id, int $user_id): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM certificate_requests cr
         JOIN residents r ON r.resident_id = cr.resident_id
         WHERE cr.request_id = ? AND r.user_id = ?'
    );
    $stmt->execute([$request_id, $user_id]);

    return $stmt->fetchColumn() > 0;
}

// ---------- Status changes ----------

// The ONLY code that updates certificate_requests.status.
// Changes the status from $from to $to in one transaction. If $extra is given, it is
// called as $extra($pdo, $request_id) in the same transaction (to save a review or release).
// Throws a RuntimeException, and changes nothing, if the change is not allowed.
function change_status(PDO $pdo, int $request_id, string $from, string $to, ?callable $extra = null, int $actor_id = 0): void
{
    // The only allowed changes. Rejected, Released and Cancelled are final.
    $allowed = [
        'Pending'      => ['Cancelled', 'For Approval', 'Rejected'],
        'For Approval' => ['Approved', 'Rejected'],
        'Approved'     => ['Released'],
    ];

    if (!in_array($to, $allowed[$from] ?? [], true)) {
        throw new RuntimeException("A request cannot change from $from to $to.");
    }

    try {
        $pdo->beginTransaction();

        // Lock the row, so nobody else can change it until we are done
        $stmt = $pdo->prepare('SELECT status, request_no FROM certificate_requests WHERE request_id = ? FOR UPDATE');
        $stmt->execute([$request_id]);
        $found = $stmt->fetch();

        if ($found === false) {
            throw new RuntimeException('Request not found.');
        }
        $current    = $found['status'];
        $request_no = $found['request_no'];

        // Check the CURRENT status, not the one the page showed earlier
        if ($current !== $from) {
            throw new RuntimeException(
                "Not allowed: this request is now $current, but it must be $from. Nothing was changed."
            );
        }

        // R27: last_updated and last_updated_by are set by every status change
        $stmt = $pdo->prepare(
            'UPDATE certificate_requests SET status = ?, last_updated = NOW(), last_updated_by = ? WHERE request_id = ?'
        );
        $stmt->execute([$to, $actor_id > 0 ? $actor_id : null, $request_id]);

        // R26: logged in the same transaction
        log_activity($pdo, $actor_id > 0 ? $actor_id : null, 'update', 'certificate_requests', $request_id,
            "$request_no: status $from -> $to");

        if ($extra !== null) {
            $extra($pdo, $request_id);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log('change_status failed: ' . $e->getMessage());
            throw new RuntimeException('The change could not be saved. Please try again.');
        }
        throw $e;
    }
}

// ---------- Staff actions ----------

// R14: save one decision. This is the only code that writes request_reviews, and it only
// INSERTs. Call it inside change_status(), so both are saved together or not at all.
function add_review(PDO $pdo, int $request_id, int $reviewer_id, string $stage, string $decision, ?string $remarks): void
{
    // decided_at is filled in by the database
    $stmt = $pdo->prepare(
        'INSERT INTO request_reviews (request_id, reviewer_id, stage, decision, remarks)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$request_id, $reviewer_id, $stage, $decision, $remarks]);
    $review_id = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare('SELECT request_no FROM certificate_requests WHERE request_id = ?');
    $stmt->execute([$request_id]);
    $words = ['forward' => 'Forwarded', 'approve' => 'Approved', 'reject' => 'Rejected'];
    log_activity($pdo, $reviewer_id, 'insert', 'request_reviews', $review_id,
        ($words[$decision] ?? $decision) . ' ' . $stmt->fetchColumn() . ($remarks ? ': ' . $remarks : ''));
}

// R12: Pending -> For Approval
function clerk_forward(PDO $pdo, int $request_id, int $clerk_id): void
{
    change_status($pdo, $request_id, 'Pending', 'For Approval',
        function (PDO $pdo, int $request_id) use ($clerk_id) {
            add_review($pdo, $request_id, $clerk_id, 'clerk', 'forward', null);
        }, $clerk_id);
}

// R12: Pending -> Rejected. Remarks are required (the page also checks the length).
function clerk_reject(PDO $pdo, int $request_id, int $clerk_id, string $remarks): void
{
    $remarks = trim($remarks);
    if ($remarks === '') {
        throw new RuntimeException('Remarks are required to reject a request.');
    }

    change_status($pdo, $request_id, 'Pending', 'Rejected',
        function (PDO $pdo, int $request_id) use ($clerk_id, $remarks) {
            add_review($pdo, $request_id, $clerk_id, 'clerk', 'reject', $remarks);
        }, $clerk_id);
}

// R13: For Approval -> Approved
function captain_approve(PDO $pdo, int $request_id, int $captain_id): void
{
    change_status($pdo, $request_id, 'For Approval', 'Approved',
        function (PDO $pdo, int $request_id) use ($captain_id) {
            add_review($pdo, $request_id, $captain_id, 'captain', 'approve', null);
        }, $captain_id);
}

// R13: For Approval -> Rejected. Remarks are required (the page also checks the length).
function captain_reject(PDO $pdo, int $request_id, int $captain_id, string $remarks): void
{
    $remarks = trim($remarks);
    if ($remarks === '') {
        throw new RuntimeException('Remarks are required to reject a request.');
    }

    change_status($pdo, $request_id, 'For Approval', 'Rejected',
        function (PDO $pdo, int $request_id) use ($captain_id, $remarks) {
            add_review($pdo, $request_id, $captain_id, 'captain', 'reject', $remarks);
        }, $captain_id);
}

// R16: Approved -> Released, with exactly one releases row, all in ONE transaction.
// The page must validate the values first.
function release_request(PDO $pdo, int $request_id, int $clerk_id, string $or_no, float $amount, string $claimed_by): void
{
    $or_no      = trim($or_no);
    $claimed_by = trim($claimed_by);
    if ($or_no === '' || $claimed_by === '' || $amount < 0) {
        throw new RuntimeException('The OR number, the claimant name and an amount of 0 or more are required.');
    }

    // change_status() locks the request row (SELECT ... FOR UPDATE), checks that it is still
    // Approved, sets it to Released, then runs this function. All of it is saved, or none.
    change_status($pdo, $request_id, 'Approved', 'Released',
        function (PDO $pdo, int $request_id) use ($clerk_id, $or_no, $amount, $claimed_by) {
            // There must be no release of this request yet
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM releases WHERE request_id = ?');
            $stmt->execute([$request_id]);
            if ($stmt->fetchColumn() > 0) {
                throw new RuntimeException('Already released.');
            }

            try {
                // released_at is filled in by the database
                $stmt = $pdo->prepare(
                    'INSERT INTO releases (request_id, released_by, or_number, amount_paid, claimed_by)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$request_id, $clerk_id, $or_no, $amount, $claimed_by]);
                log_activity($pdo, $clerk_id, 'insert', 'releases', (int) $pdo->lastInsertId(),
                    "Released request $request_id (receipt $or_no, claimed by $claimed_by)");
            } catch (PDOException $e) {
                // Last line of defence: the UNIQUE key on releases.request_id
                // (MySQL error 1062 = duplicate value)
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    throw new RuntimeException('Already released.');
                }
                throw $e;
            }
        }, $clerk_id);
}

// ---------- Search and activity ----------

// The clerk's lists: requests with this status, optionally filtered by a search text.
// $status is 'Pending' or 'Approved'. The text is looked for (LIKE) in the request number,
// the resident's name and the purpose. An empty text shows every request of that status.
// Fields: request_id, request_no, requested_at, purpose, full_name, address, contact_no,
// type_name, approved_at (date of the captain's approval, or null).
function search_requests(PDO $pdo, string $status, string $text = ''): array
{
    // Pending: oldest request first. Approved: oldest approval first, so only the Approved
    // list also looks up the approval date (NULL AS approved_at for the others).
    if ($status === 'Approved') {
        $approved = "(SELECT rv.decided_at
                      FROM request_reviews rv
                      WHERE rv.request_id = cr.request_id AND rv.stage = 'captain' AND rv.decision = 'approve'
                      ORDER BY rv.decided_at DESC, rv.review_id DESC
                      LIMIT 1) AS approved_at";
        $order = 'approved_at ASC, cr.request_id ASC';
    } else {
        $approved = 'NULL AS approved_at';
        $order = 'cr.requested_at ASC, cr.request_id ASC';
    }

    $sql = "SELECT cr.request_id, cr.request_no, cr.requested_at, cr.purpose,
                   u.full_name, r.address, r.contact_no, ct.type_name,
                   $approved
            FROM certificate_requests cr
            JOIN residents r ON r.resident_id = cr.resident_id
            JOIN users u ON u.user_id = r.user_id
            JOIN certificate_types ct ON ct.type_id = cr.type_id
            WHERE cr.status = ?";
    $params = [$status];

    $text = trim($text);
    if ($text !== '') {
        // % and _ typed by the person are plain characters, not wildcards
        $like = like_pattern($text);
        $sql .= ' AND (cr.request_no LIKE ? OR u.full_name LIKE ? OR cr.purpose LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    // $order is one of the two fixed texts above, never input
    $stmt = $pdo->prepare($sql . ' ORDER BY ' . $order);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

// A LIKE pattern for a search text: % and _ typed by the person are plain characters
function like_pattern(string $text): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text) . '%';
}

// ---------- Activity log (R26) ----------

// Write one row to activity_logs. Call it INSIDE the transaction of the change it describes,
// so the change and its log row are saved together or not at all.
// $action: 'insert', 'update' or 'delete'. $target: the table name. The name and role of the
// person are copied into the row, so the row still reads well after that user is deleted.
function log_activity(PDO $pdo, ?int $user_id, string $action, string $target, int $target_id, string $details): void
{
    $name = 'System';
    $role = 'system';
    if ($user_id !== null) {
        $stmt = $pdo->prepare('SELECT full_name, role FROM users WHERE user_id = ?');
        $stmt->execute([$user_id]);
        if ($who = $stmt->fetch()) {
            $name = $who['full_name'];
            $role = $who['role'];
        } else {
            $user_id = null;
        }
    }
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, user_name, user_role, action, target, target_id, details)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$user_id, $name, $role, $action, $target, $target_id, mb_substr($details, 0, 255)]);
}

// The Activity page: newest first, optional search text and action filter.
// Fields: log_id, user_name, user_role, action, target, target_id, details, logged_at.
function search_activity(PDO $pdo, string $text = '', string $action = '', int $limit = 200): array
{
    $sql = 'SELECT log_id, user_name, user_role, action, target, target_id, details, logged_at
            FROM activity_logs WHERE 1 = 1';
    $params = [];

    if (in_array($action, ['insert', 'update', 'delete'], true)) {
        $sql .= ' AND action = ?';
        $params[] = $action;
    }
    $text = trim($text);
    if ($text !== '') {
        $like = like_pattern($text);
        $sql .= ' AND (user_name LIKE ? OR details LIKE ? OR target LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    // $limit is an int, so safe to write into the SQL
    $stmt = $pdo->prepare($sql . ' ORDER BY logged_at DESC, log_id DESC LIMIT ' . max(1, $limit));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ---------- Proof file upload (R19) ----------

const PROOF_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
const PROOF_MAX_BYTES = 2097152;   // 2 MB

function proof_dir(): string
{
    return __DIR__ . '/../uploads';
}

// Check and store the file of <input type="file" name="proof">.
// Returns null when no file was chosen, ['file' => random name, 'original' => name shown to
// people] when it was saved. Throws RuntimeException with a message for the form otherwise.
function save_proof(array $file): ?array
{
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('The file is too big. The most allowed is 2 MB.');
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The file could not be uploaded. Please try again.');
    }
    if ($file['size'] > PROOF_MAX_BYTES) {
        throw new RuntimeException('The file is too big. The most allowed is 2 MB.');
    }

    // The real type is read from the file itself, not from its name or the browser's word
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(PROOF_TYPES[$mime])) {
        throw new RuntimeException('Only JPG, PNG or PDF files are allowed.');
    }

    // The name on disk is random: the person's file name is never used as a path
    $name = bin2hex(random_bytes(16)) . '.' . PROOF_TYPES[$mime];
    if (!is_dir(proof_dir())) {
        mkdir(proof_dir(), 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], proof_dir() . '/' . $name)) {
        throw new RuntimeException('The file could not be saved. Please try again.');
    }

    // Only the visible part of the original name is kept, for display
    $original = preg_replace('/[^\p{L}\p{N} ._-]/u', '', basename((string) $file['name']));
    $original = mb_substr($original === '' ? 'proof.' . PROOF_TYPES[$mime] : $original, 0, 150);

    return ['file' => $name, 'original' => $original];
}

// Remove a stored proof file. The name must look like one we made (32 hex + extension).
function delete_proof_file(?string $name): void
{
    if ($name !== null && preg_match('/^[0-9a-f]{32}\.(jpg|png|pdf)$/', $name)) {
        $path = proof_dir() . '/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

// ---------- Viewing, editing and deleting requests ----------

// One request with its type, resident and owner. Null if it does not exist.
function get_request(PDO $pdo, int $request_id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT cr.*, ct.type_name, ct.fee, r.user_id AS owner_id, u.full_name, u.email,
                r.address, r.contact_no, r.birthdate, r.civil_status
         FROM certificate_requests cr
         JOIN certificate_types ct ON ct.type_id = cr.type_id
         JOIN residents r ON r.resident_id = cr.resident_id
         JOIN users u ON u.user_id = r.user_id
         WHERE cr.request_id = ?'
    );
    $stmt->execute([$request_id]);
    return $stmt->fetch() ?: null;
}

// The decisions made on a request, oldest first
function reviews_for_request(PDO $pdo, int $request_id): array
{
    $stmt = $pdo->prepare(
        'SELECT rv.stage, rv.decision, rv.remarks, rv.decided_at, u.full_name
         FROM request_reviews rv JOIN users u ON u.user_id = rv.reviewer_id
         WHERE rv.request_id = ? ORDER BY rv.decided_at, rv.review_id'
    );
    $stmt->execute([$request_id]);
    return $stmt->fetchAll();
}

// May this user open the proof file of this request? The owner, the clerk and the captain.
function can_view_proof(PDO $pdo, array $user, array $request): bool
{
    return in_array($user['role'], ['clerk', 'captain'], true)
        || ($user['role'] === 'resident' && (int) $request['owner_id'] === (int) $user['id']);
}

// R20: change the purpose and the proof of a Pending request.
// $proof: a newly saved file (replaces the old one) or null. $remove: remove the old file.
// Returns the name of the old file that is no longer used (delete it after the commit).
function update_request(PDO $pdo, int $request_id, int $actor_id, string $purpose, ?array $proof, bool $remove): ?string
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT request_no, resident_id, type_id, status, proof_file, proof_original
             FROM certificate_requests WHERE request_id = ? FOR UPDATE'
        );
        $stmt->execute([$request_id]);
        $old = $stmt->fetch();

        if (!$old) {
            throw new RuntimeException('Request not found.');
        }
        if ($old['status'] !== 'Pending') {
            throw new RuntimeException('Only a Pending request can be edited. This one is now ' . $old['status'] . '.');
        }
        // R8 again, not counting this request itself
        if (has_active_request($pdo, (int) $old['resident_id'], (int) $old['type_id'], $purpose, $request_id)) {
            throw new RuntimeException('You already have an active request of this type with the same purpose.');
        }

        $file     = $old['proof_file'];
        $original = $old['proof_original'];
        $unused   = null;
        if ($proof !== null) {
            $unused   = $file;
            $file     = $proof['file'];
            $original = $proof['original'];
        } elseif ($remove) {
            $unused   = $file;
            $file     = null;
            $original = null;
        }

        $stmt = $pdo->prepare(
            'UPDATE certificate_requests
             SET purpose = ?, proof_file = ?, proof_original = ?, last_updated = NOW(), last_updated_by = ?
             WHERE request_id = ?'
        );
        $stmt->execute([$purpose, $file, $original, $actor_id, $request_id]);

        log_activity($pdo, $actor_id, 'update', 'certificate_requests', $request_id,
            'Edited ' . $old['request_no'] . ' (purpose' . ($unused !== null || $proof ? ', proof file' : '') . ')');

        $pdo->commit();
        return $unused;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($proof !== null) {
            delete_proof_file($proof['file']);   // the new file was not used
        }
        if ($e instanceof PDOException) {
            error_log('update_request failed: ' . $e->getMessage());
            throw new RuntimeException('The request could not be saved. Please try again.');
        }
        throw $e;
    }
}

// R22: delete a Cancelled request of this resident. Returns its proof file name (delete it
// after the commit). Reviews and releases cannot exist for a Cancelled request (R14).
function delete_request(PDO $pdo, int $request_id, int $actor_id): ?string
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT request_no, status, proof_file FROM certificate_requests WHERE request_id = ? FOR UPDATE');
        $stmt->execute([$request_id]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new RuntimeException('Request not found.');
        }
        if ($row['status'] !== 'Cancelled') {
            throw new RuntimeException('Only a Cancelled request can be deleted.');
        }

        log_activity($pdo, $actor_id, 'delete', 'certificate_requests', $request_id, 'Deleted cancelled request ' . $row['request_no']);

        $stmt = $pdo->prepare('DELETE FROM certificate_requests WHERE request_id = ?');
        $stmt->execute([$request_id]);

        $pdo->commit();
        return $row['proof_file'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log('delete_request failed: ' . $e->getMessage());
            throw new RuntimeException('The request could not be deleted. Please try again.');
        }
        throw $e;
    }
}

// ---------- Residents and users ----------

// The resident row of a user (with name and email), or null
function get_resident_by_user(PDO $pdo, int $user_id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT r.resident_id, r.user_id, r.birthdate, r.civil_status, r.address, r.contact_no, r.date_added,
                u.full_name, u.email, u.is_suspended, u.created_at
         FROM residents r JOIN users u ON u.user_id = r.user_id WHERE r.user_id = ?'
    );
    $stmt->execute([$user_id]);
    return $stmt->fetch() ?: null;
}

// R21: the resident changes civil status, address and contact number
function update_resident_profile(PDO $pdo, int $user_id, string $civil_status, string $address, string $contact_no): void
{
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE residents SET civil_status = ?, address = ?, contact_no = ?, last_updated = NOW(), last_updated_by = ?
             WHERE user_id = ?'
        );
        $stmt->execute([$civil_status, $address, $contact_no, $user_id, $user_id]);
        $stmt = $pdo->prepare('SELECT resident_id FROM residents WHERE user_id = ?');
        $stmt->execute([$user_id]);
        log_activity($pdo, $user_id, 'update', 'residents', (int) $stmt->fetchColumn(), 'Updated own profile (civil status, address, contact number)');
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('update_resident_profile failed: ' . $e->getMessage());
        throw new RuntimeException('Your details could not be saved. Please try again.');
    }
}

// R24: the Users page. $group is 'resident' or 'staff'. Search looks in name and email.
// Fields: user_id, full_name, email, role, is_suspended, created_at, request_count.
function list_users(PDO $pdo, string $group, string $text = ''): array
{
    $sql = "SELECT u.user_id, u.full_name, u.email, u.role, u.is_suspended, u.created_at,
                   (SELECT COUNT(*) FROM certificate_requests cr
                    JOIN residents r ON r.resident_id = cr.resident_id WHERE r.user_id = u.user_id) AS request_count
            FROM users u WHERE " . ($group === 'resident' ? "u.role = 'resident'" : "u.role <> 'resident'");
    $params = [];
    $text = trim($text);
    if ($text !== '') {
        $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
        $like = like_pattern($text);
        array_push($params, $like, $like);
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY u.full_name, u.user_id');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// All requests of one resident (by user id), newest first
function requests_for_user(PDO $pdo, int $user_id): array
{
    $stmt = $pdo->prepare(
        'SELECT cr.request_id, cr.request_no, cr.purpose, cr.status, cr.requested_at, ct.type_name
         FROM certificate_requests cr
         JOIN residents r ON r.resident_id = cr.resident_id
         JOIN certificate_types ct ON ct.type_id = cr.type_id
         WHERE r.user_id = ? ORDER BY cr.requested_at DESC, cr.request_id DESC'
    );
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// R23: the clerk suspends or unsuspends a resident
function set_suspended(PDO $pdo, int $target_user_id, bool $suspend, int $actor_id): void
{
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ? AND role = 'resident' FOR UPDATE");
        $stmt->execute([$target_user_id]);
        $name = $stmt->fetchColumn();
        if ($name === false) {
            throw new RuntimeException('Resident not found.');
        }
        $stmt = $pdo->prepare('UPDATE users SET is_suspended = ?, last_updated = NOW(), last_updated_by = ? WHERE user_id = ?');
        $stmt->execute([$suspend ? 1 : 0, $actor_id, $target_user_id]);
        log_activity($pdo, $actor_id, 'update', 'users', $target_user_id, ($suspend ? 'Suspended ' : 'Unsuspended ') . $name);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log('set_suspended failed: ' . $e->getMessage());
            throw new RuntimeException('The change could not be saved. Please try again.');
        }
        throw $e;
    }
}

// R25: the clerk deletes a resident whose requests are all Cancelled (or who has none).
// Requests, resident row and user row go in one transaction. Returns the proof file names
// to remove from disk after the commit.
function delete_resident(PDO $pdo, int $target_user_id, int $actor_id): array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ? AND role = 'resident' FOR UPDATE");
        $stmt->execute([$target_user_id]);
        $name = $stmt->fetchColumn();
        if ($name === false) {
            throw new RuntimeException('Resident not found.');
        }

        $stmt = $pdo->prepare(
            "SELECT cr.request_id, cr.status, cr.proof_file FROM certificate_requests cr
             JOIN residents r ON r.resident_id = cr.resident_id WHERE r.user_id = ? FOR UPDATE"
        );
        $stmt->execute([$target_user_id]);
        $requests = $stmt->fetchAll();
        foreach ($requests as $q) {
            if ($q['status'] !== 'Cancelled') {
                throw new RuntimeException('This resident has requests that are not Cancelled, so the account cannot be deleted. You can suspend it instead.');
            }
        }

        $stmt = $pdo->prepare('SELECT resident_id FROM residents WHERE user_id = ?');
        $stmt->execute([$target_user_id]);
        $resident_id = (int) $stmt->fetchColumn();

        // The log is written before the rows go (R26)
        log_activity($pdo, $actor_id, 'delete', 'users', $target_user_id,
            'Deleted resident ' . $name . ' and ' . count($requests) . ' cancelled request(s)');

        $files = [];
        foreach ($requests as $q) {
            $pdo->prepare('DELETE FROM certificate_requests WHERE request_id = ?')->execute([$q['request_id']]);
            if ($q['proof_file']) {
                $files[] = $q['proof_file'];
            }
        }
        $pdo->prepare('DELETE FROM residents WHERE resident_id = ?')->execute([$resident_id]);
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$target_user_id]);

        $pdo->commit();
        return $files;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException) {
            error_log('delete_resident failed: ' . $e->getMessage());
            throw new RuntimeException('The resident could not be deleted. Please try again.');
        }
        throw $e;
    }
}

// ---------- Reports ----------

// R17: the releases, oldest first. A filter that is null is not applied.
// $from and $to are dates 'YYYY-MM-DD'. The page must validate them first.
function release_log(PDO $pdo, ?string $from, ?string $to, ?int $type_id): array
{
    $sql = 'SELECT rl.released_at, cr.request_no, ru.full_name AS resident_name, ct.type_name,
                   rl.or_number, rl.amount_paid, rl.claimed_by, su.full_name AS released_by_name
            FROM releases rl
            JOIN certificate_requests cr ON cr.request_id = rl.request_id
            JOIN residents r ON r.resident_id = cr.resident_id
            JOIN users ru ON ru.user_id = r.user_id
            JOIN certificate_types ct ON ct.type_id = cr.type_id
            JOIN users su ON su.user_id = rl.released_by
            WHERE 1 = 1';
    $params = [];

    // Only fixed text is added to the SQL. The values go in through the ? placeholders.
    if ($from !== null) {
        $sql .= ' AND rl.released_at >= ?';
        $params[] = $from;
    }
    if ($to !== null) {
        // Before the start of the NEXT day, so the whole To date is included
        $sql .= ' AND rl.released_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $to;
    }
    if ($type_id !== null) {
        $sql .= ' AND cr.type_id = ?';
        $params[] = $type_id;
    }

    $sql .= ' ORDER BY rl.released_at ASC, rl.release_id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

// R18: one row per certificate type for the chosen month:
// type_id, type_name, number_released, total_fees. Types with no release show 0.
function monthly_report(PDO $pdo, int $year, int $month): array
{
    $start = sprintf('%04d-%02d-01', $year, $month);   // first day of the month

    // LEFT JOIN keeps every type. The date test is in the ON part:
    // in a WHERE part it would remove the types that have no release.
    $stmt = $pdo->prepare(
        'SELECT ct.type_id, ct.type_name,
                COUNT(rl.release_id) AS number_released,
                COALESCE(SUM(rl.amount_paid), 0) AS total_fees
         FROM certificate_types ct
         LEFT JOIN certificate_requests cr ON cr.type_id = ct.type_id
         LEFT JOIN releases rl
                ON rl.request_id = cr.request_id
               AND rl.released_at >= ?
               AND rl.released_at < DATE_ADD(?, INTERVAL 1 MONTH)
         GROUP BY ct.type_id, ct.type_name
         ORDER BY ct.type_id'
    );
    $stmt->execute([$start, $start]);

    return $stmt->fetchAll();
}
