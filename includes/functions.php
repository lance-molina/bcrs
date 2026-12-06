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
// look people up in the same way. Fields: user_id, full_name, password_hash, role.
function find_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ?');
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
function has_active_request(PDO $pdo, int $resident_id, int $type_id, string $purpose): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM certificate_requests
         WHERE resident_id = ? AND type_id = ? AND purpose = ?
           AND status IN ('Pending', 'For Approval', 'Approved')"
    );
    $stmt->execute([$resident_id, $type_id, $purpose]);

    return $stmt->fetchColumn() > 0;
}

// Save a new Pending request and return its request number, for example BRG-2026-00012.
// The page must validate the type and the purpose first.
// Throws a RuntimeException with a friendly message if the request cannot be saved.
function create_request(PDO $pdo, int $resident_id, int $type_id, string $purpose): string
{
    try {
        $pdo->beginTransaction();

        // Lock this resident's row. If two submissions arrive at the same moment,
        // the second one waits here until the first one is saved.
        $stmt = $pdo->prepare('SELECT resident_id FROM residents WHERE resident_id = ? FOR UPDATE');
        $stmt->execute([$resident_id]);

        if (has_active_request($pdo, $resident_id, $type_id, $purpose)) {
            throw new RuntimeException(
                'You already have an open request for this certificate with the same purpose. '
                . 'If you need another copy for a different use, choose a different purpose.'
            );
        }

        // The request number needs the new id, so insert with a temporary unique number first
        $temp_no = 'TMP-' . bin2hex(random_bytes(8));

        $stmt = $pdo->prepare(
            "INSERT INTO certificate_requests (request_no, resident_id, type_id, purpose, status)
             VALUES (?, ?, ?, ?, 'Pending')"
        );
        $stmt->execute([$temp_no, $resident_id, $type_id, $purpose]);
        $request_id = (int) $pdo->lastInsertId();

        // BRG-<year>-<id with at least 5 digits>
        $request_no = sprintf('BRG-%s-%05d', date('Y'), $request_id);

        $stmt = $pdo->prepare('UPDATE certificate_requests SET request_no = ? WHERE request_id = ?');
        $stmt->execute([$request_no, $request_id]);

        $pdo->commit();
        return $request_no;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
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
function change_status(PDO $pdo, int $request_id, string $from, string $to, ?callable $extra = null): void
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
        $stmt = $pdo->prepare('SELECT status FROM certificate_requests WHERE request_id = ? FOR UPDATE');
        $stmt->execute([$request_id]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            throw new RuntimeException('Request not found.');
        }

        // Check the CURRENT status, not the one the page showed earlier
        if ($current !== $from) {
            throw new RuntimeException(
                "Not allowed: this request is now $current, but it must be $from. Nothing was changed."
            );
        }

        $stmt = $pdo->prepare('UPDATE certificate_requests SET status = ? WHERE request_id = ?');
        $stmt->execute([$to, $request_id]);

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
}

// R12: Pending -> For Approval
function clerk_forward(PDO $pdo, int $request_id, int $clerk_id): void
{
    change_status($pdo, $request_id, 'Pending', 'For Approval',
        function (PDO $pdo, int $request_id) use ($clerk_id) {
            add_review($pdo, $request_id, $clerk_id, 'clerk', 'forward', null);
        });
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
        });
}

// R13: For Approval -> Approved
function captain_approve(PDO $pdo, int $request_id, int $captain_id): void
{
    change_status($pdo, $request_id, 'For Approval', 'Approved',
        function (PDO $pdo, int $request_id) use ($captain_id) {
            add_review($pdo, $request_id, $captain_id, 'captain', 'approve', null);
        });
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
        });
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
            } catch (PDOException $e) {
                // Last line of defence: the UNIQUE key on releases.request_id
                // (MySQL error 1062 = duplicate value)
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    throw new RuntimeException('Already released.');
                }
                throw $e;
            }
        });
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
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text) . '%';
        $sql .= ' AND (cr.request_no LIKE ? OR u.full_name LIKE ? OR cr.purpose LIKE ?)';
        array_push($params, $like, $like, $like);
    }

    // $order is one of the two fixed texts above, never input
    $stmt = $pdo->prepare($sql . ' ORDER BY ' . $order);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

// Who did what, and when: the latest actions on requests, newest first.
// It joins what the database already records: the submit time of each request, every
// decision in request_reviews and every release in releases.
// Fields: happened_at, who, role, action, request_no, details (and step, only used to put
// actions of the same second in workflow order: submit, forward, decide, release).
function activity_log(PDO $pdo, int $limit = 200): array
{
    $sql = "SELECT * FROM (
                SELECT cr.requested_at AS happened_at, u.full_name AS who, u.role AS role,
                       'Submitted' AS action, cr.request_no AS request_no,
                       CONCAT(ct.type_name, ': ', cr.purpose) AS details, 1 AS step
                FROM certificate_requests cr
                JOIN residents r ON r.resident_id = cr.resident_id
                JOIN users u ON u.user_id = r.user_id
                JOIN certificate_types ct ON ct.type_id = cr.type_id
              UNION ALL
                SELECT rv.decided_at, u.full_name, u.role,
                       CASE rv.decision WHEN 'forward' THEN 'Forwarded'
                                        WHEN 'approve' THEN 'Approved'
                                        ELSE 'Rejected' END,
                       cr.request_no, COALESCE(rv.remarks, ''),
                       CASE rv.decision WHEN 'forward' THEN 2 ELSE 3 END
                FROM request_reviews rv
                JOIN certificate_requests cr ON cr.request_id = rv.request_id
                JOIN users u ON u.user_id = rv.reviewer_id
              UNION ALL
                SELECT rl.released_at, u.full_name, u.role, 'Released', cr.request_no,
                       CONCAT('Receipt ', rl.or_number, ', claimed by ', rl.claimed_by), 4
                FROM releases rl
                JOIN certificate_requests cr ON cr.request_id = rl.request_id
                JOIN users u ON u.user_id = rl.released_by
            ) AS log
            ORDER BY happened_at DESC, step DESC, request_no DESC
            LIMIT " . max(1, $limit);   // an int, so safe to write into the SQL

    return $pdo->query($sql)->fetchAll();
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
