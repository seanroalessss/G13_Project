<?php
session_start();
require_once __DIR__ . '/db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function flash($message, $type = 'success') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function goHome() {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $name = trim($_POST['fullName'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $contact = trim($_POST['contactNumber'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            flash('Please provide a valid name and email, and a password with at least 8 characters.', 'error');
            goHome();
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            flash('That email address is already registered.', 'error');
            goHome();
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, contact_number, password_hash)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $email,
            $contact,
            password_hash($password, PASSWORD_DEFAULT)
        ]);

        flash('Account created. You can now sign in.');
        goHome();
    }

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, role
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            goHome();
        }

        flash('Incorrect email address or password.', 'error');
        goHome();
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;
    }

    if (!isset($_SESSION['user'])) {
        flash('Please sign in first.', 'error');
        goHome();
    }

    $uid = (int)$_SESSION['user']['id'];
    $role = $_SESSION['user']['role'];

    try {
        switch ($action) {
            case 'document_request':
                $documentType = trim($_POST['document_type'] ?? '');
                $purpose = trim($_POST['purpose'] ?? '');

                if ($documentType === '' || $purpose === '') {
                    throw new RuntimeException('Please select a document and provide its purpose.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO document_requests (user_id, document_type, purpose, notes)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    $uid,
                    $documentType,
                    $purpose,
                    trim($_POST['notes'] ?? '')
                ]);
                break;

            case 'concern_report':
                $stmt = $pdo->prepare(
                    'INSERT INTO concern_reports (user_id, purok, street, issue_type, details)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $uid,
                    trim($_POST['purok'] ?? ''),
                    trim($_POST['street'] ?? ''),
                    trim($_POST['issue_type'] ?? ''),
                    trim($_POST['details'] ?? '')
                ]);
                break;

            case 'resident_profile':
                $stmt = $pdo->prepare(
                    'INSERT INTO residents
                        (user_id, date_of_birth, place_of_birth, years_of_residency,
                         occupation, civil_status, nationality, education_level)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        date_of_birth=VALUES(date_of_birth),
                        place_of_birth=VALUES(place_of_birth),
                        years_of_residency=VALUES(years_of_residency),
                        occupation=VALUES(occupation),
                        civil_status=VALUES(civil_status),
                        nationality=VALUES(nationality),
                        education_level=VALUES(education_level)'
                );
                $stmt->execute([
                    $uid,
                    $_POST['date_of_birth'] ?: null,
                    trim($_POST['place_of_birth'] ?? ''),
                    (int)($_POST['years_of_residency'] ?? 0),
                    trim($_POST['occupation'] ?? ''),
                    trim($_POST['civil_status'] ?? ''),
                    trim($_POST['nationality'] ?? ''),
                    trim($_POST['education_level'] ?? '')
                ]);
                break;

            case 'announcement':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can publish announcements.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO announcements (admin_id, title, content, publish_at)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    $uid,
                    trim($_POST['title'] ?? ''),
                    trim($_POST['content'] ?? ''),
                    $_POST['publish_at'] ?: null
                ]);
                break;

            case 'health_schedule':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can update health center schedules.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO healthcenter_schedule (day_of_week, opens_at, closes_at, status_note)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    $_POST['day_of_week'],
                    $_POST['opens_at'] ?: null,
                    $_POST['closes_at'] ?: null,
                    trim($_POST['status_note'] ?? '')
                ]);
                break;

            case 'medicine':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can update medicine availability.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO medicines (medicine_name, quantity_available, unit, availability_note)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        quantity_available=VALUES(quantity_available),
                        unit=VALUES(unit),
                        availability_note=VALUES(availability_note)'
                );
                $stmt->execute([
                    trim($_POST['medicine_name'] ?? ''),
                    (int)($_POST['quantity_available'] ?? 0),
                    trim($_POST['unit'] ?? 'pcs'),
                    trim($_POST['availability_note'] ?? '')
                ]);
                break;

            case 'project':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can add project disclosures.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO projects
                        (project_name, contractor, start_date, end_date, allocated_budget,
                         purok, street, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    trim($_POST['project_name'] ?? ''),
                    trim($_POST['contractor'] ?? ''),
                    $_POST['start_date'] ?: null,
                    $_POST['end_date'] ?: null,
                    (float)($_POST['allocated_budget'] ?? 0),
                    trim($_POST['purok'] ?? ''),
                    trim($_POST['street'] ?? ''),
                    trim($_POST['description'] ?? '')
                ]);
                break;

            case 'office':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can update barangay office information.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO barangay_offices (office_name, description, contact_details, office_hours)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([
                    trim($_POST['office_name'] ?? ''),
                    trim($_POST['description'] ?? ''),
                    trim($_POST['contact_details'] ?? ''),
                    trim($_POST['office_hours'] ?? '')
                ]);
                break;

            case 'hotline':
                if ($role !== 'admin') {
                    throw new RuntimeException('Only an administrator can update emergency hotlines.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO emergency_hotlines (agency_name, phone_number, details)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([
                    trim($_POST['agency_name'] ?? ''),
                    trim($_POST['phone_number'] ?? ''),
                    trim($_POST['details'] ?? '')
                ]);
                break;

            default:
                throw new RuntimeException('Unknown request.');
        }

        flash('Your information has been saved successfully.');
    } catch (Throwable $ex) {
        flash(
            $ex instanceof PDOException
                ? 'Unable to save. Please check the required fields and database setup.'
                : $ex->getMessage(),
            'error'
        );
    }

    goHome();
}

$loggedIn = isset($_SESSION['user']);
$uid = $loggedIn ? (int)$_SESSION['user']['id'] : 0;
$role = $loggedIn ? $_SESSION['user']['role'] : 'resident';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function rows($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#970b43">
    <title>Barangay Sevariel E-Services</title>
    <link rel="stylesheet" href="StyleSheet1.css">
</head>
<body>

<?php if (!$loggedIn): ?>

<main class="page">
    <section class="welcome-panel">
        <div class="petal-layer" id="petalLayer" aria-hidden="true"></div>
        <div class="welcome-content">
            <div class="brand-lockup">
                <img class="brand-logo" src="assets/download.png" alt="Barangay Sevariel Logo">
                <p class="eyebrow brand-name">BARANGAY SEVARIEL E-SERVICES</p>
            </div>
            <div class="welcome-copy">
                <h1>Services for our community, made simpler.</h1>
                <p class="welcome-text">
                    Request documents, submit concerns, and stay updated with your barangay.
                </p>
            </div>
        </div>
        <div class="decor-circle circle-one"></div>
        <div class="decor-circle circle-two"></div>
    </section>

    <section class="form-panel">
        <div class="form-wrap">
            <div class="mobile-brand">
                <img class="brand-logo" src="assets/download.png" alt="Barangay Sevariel Logo">
                <span>BARANGAY SEVARIEL E-SERVICES</span>
            </div>

            <div class="form-heading">
                <p class="eyebrow">WELCOME, KA-BARANGAY!</p>
                <h2 id="formTitle">Sign in to your account</h2>
                <p id="formSubtitle">Enter your details to access your account.</p>
            </div>

            <?php if ($flash): ?>
                <div class="notice <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <form id="loginForm" class="account-form" method="post" novalidate>
                <input type="hidden" name="action" value="login">

                <div class="field">
                    <label for="loginEmail">Email address</label>
                    <input id="loginEmail" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="loginPassword">Password</label>
                    <input id="loginPassword" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                </div>

                <div class="form-row">
                    <label class="check-label">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>
                    <span class="small-note">Contact the barangay admin for password help.</span>
                </div>

                <button type="submit" class="primary-button">Sign in</button>
                <p class="switch-copy">
                    Don’t have an account?
                    <button type="button" class="text-link switch-button" data-form="register">Create one</button>
                </p>
            </form>

            <form id="registerForm" class="account-form hidden" method="post" novalidate>
                <input type="hidden" name="action" value="register">

                <div class="field">
                    <label for="fullName">Full name</label>
                    <input id="fullName" name="fullName" type="text" placeholder="Juan Dela Cruz" autocomplete="name" required>
                </div>

                <div class="field">
                    <label for="registerEmail">Email address</label>
                    <input id="registerEmail" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="contactNumber">Contact number</label>
                    <input id="contactNumber" name="contactNumber" type="tel" placeholder="09XX XXX XXXX" autocomplete="tel">
                </div>

                <div class="field">
                    <label for="registerPassword">Password</label>
                    <input id="registerPassword" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required>
                </div>

                <label class="check-label terms-label">
                    <input type="checkbox" required>
                    <span>I consent to the collection and processing of my information for barangay services, in accordance with the Data Privacy Act of 2012.</span>
                </label>

                <button type="submit" class="primary-button">Create account</button>
                <p class="switch-copy">
                    Already registered?
                    <button type="button" class="text-link switch-button" data-form="login">Sign in</button>
                </p>
            </form>

            <footer class="form-footer">© 2026 Barangay Sevariel E-Services Management System</footer>
        </div>
    </section>
</main>

<?php else: ?>

<header class="site-header">
    <img src="assets/download.png" alt="Barangay Sevariel Seal">
    <h1>BARANGAY SEVARIEL E-SERVICES DASHBOARD</h1>
    <div class="header-user">
        <span>Welcome, <?= e($_SESSION['user']['name']) ?> · <?= e(ucfirst($_SESSION['user']['role'])) ?></span>
        <form method="post">
            <input type="hidden" name="action" value="logout">
            <button class="logout-button">Sign out</button>
        </form>
    </div>
</header>

<?php if ($flash): ?>
    <div class="notice dashboard-notice <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<main class="dashboard">
    <section class="dashboard-welcome">
        <div class="script-title">Welcome to</div>
        <h2>BARANGAY SEVARIEL E-SERVICES WEBSITE</h2>
        <p>
            Your convenient and reliable online platform for accessing barangay services,
            requesting essential documents, and staying updated with community announcements anytime, anywhere.
        </p>
    </section>

    <nav class="service-grid" aria-label="Barangay services">
        <div class="service-row layer-one">
            <a class="service-card document-service-card" href="#documents">
                <span aria-hidden="true">📄</span>
                <strong>Document Request</strong>
                <small>Request a barangay document online</small>
            </a>
            <a class="service-card" href="#concerns">
                <span aria-hidden="true">⚠️</span>
                <strong>Report Concerns or Issues</strong>
                <small>Tell us about a community concern</small>
            </a>
            <a class="service-card" href="#medical">
                <span aria-hidden="true">🧰</span>
                <strong>Medical Assistance</strong>
                <small>View health services and schedules</small>
            </a>
        </div>

        <div class="service-row layer-two">
            <a class="service-card" href="#announcements">
                <span aria-hidden="true">📢</span>
                <strong>Announcements</strong>
                <small>Keep up with barangay updates</small>
            </a>
            <a class="service-card" href="#projects">
                <span aria-hidden="true">📋</span>
                <strong>Project Disclosure</strong>
                <small>Review local projects</small>
            </a>
        </div>

        <div class="service-row layer-three">
            <a class="service-card" href="#offices">
                <span aria-hidden="true">🏢</span>
                <strong>Barangay Offices</strong>
                <small>Find office information</small>
            </a>
            <a class="service-card" href="#profile">
                <span aria-hidden="true">👤</span>
                <strong>Resident Profiling</strong>
                <small>Update your resident details</small>
            </a>
        </div>

        <div class="service-row layer-four">
            <a class="service-card" href="#hotlines">
                <span aria-hidden="true">☎️</span>
                <strong>Emergency Hotlines</strong>
                <small>View verified contact numbers</small>
            </a>
        </div>
    </nav>

    <section class="module-grid">

        <article class="module-card document-module" id="documents">
            <div class="module-heading-row">
                <div>
                    <p class="module-kicker">ONLINE SERVICE</p>
                    <h2 id="documents-title">Document Request</h2>
                    <p>Choose the document you need and tell us its purpose. You can check the status of your requests below.</p>
                </div>
                <span class="module-icon" aria-hidden="true">📄</span>
            </div>

            <form method="post" class="data-form document-form">
                <input type="hidden" name="action" value="document_request">

                <label>
                    Type of document
                    <select name="document_type" required>
                        <option value="">Select document</option>
                        <option>Barangay Clearance</option>
                        <option>Certificate of Residency</option>
                        <option>Certificate of Indigency</option>
                        <option>Business Clearance</option>
                        <option>Other</option>
                    </select>
                </label>

                <label>
                    Purpose
                    <input name="purpose" required placeholder="e.g. Employment, school requirement">
                </label>

                <label class="document-notes">
                    Additional details
                    <textarea name="notes" rows="3" placeholder="Add any details that may help process your request"></textarea>
                </label>

                <button class="primary-button document-submit">Submit document request</button>
            </form>

            <div class="request-history">
                <h3>Your requests</h3>
                <?php
                $items = rows(
                    $pdo,
                    'SELECT document_type, purpose, status, created_at
                     FROM document_requests
                     WHERE user_id=?
                     ORDER BY created_at DESC',
                    [$uid]
                );
                ?>

                <?php if (!$items): ?>
                    <p class="empty">No document requests yet. Your submitted requests will appear here.</p>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <p class="record">
                            <b><?= e($item['document_type']) ?></b> — <?= e($item['purpose']) ?>
                            <small><?= e($item['status']) ?> · <?= e($item['created_at']) ?></small>
                        </p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </article>

        <article class="module-card" id="concerns">
            <h2>Reporting Concerns or Issues</h2>
            <p>Provide the location and details of the concern.</p>

            <form method="post" class="data-form">
                <input type="hidden" name="action" value="concern_report">
                <label>Purok<input name="purok" required></label>
                <label>Street<input name="street" required></label>
                <label>
                    Type of issue
                    <select name="issue_type" required>
                        <option value="">Select issue</option>
                        <option>Road or drainage</option>
                        <option>Waste management</option>
                        <option>Noise complaint</option>
                        <option>Public safety</option>
                        <option>Other</option>
                    </select>
                </label>
                <label>Details<textarea name="details" rows="3" required></textarea></label>
                <button class="primary-button">Submit concern</button>
            </form>

            <?php
            $items = rows(
                $pdo,
                'SELECT issue_type, purok, street, status, created_at
                 FROM concern_reports WHERE user_id=? ORDER BY created_at DESC',
                [$uid]
            );
            ?>
            <h3>Your reports</h3>
            <?php if (!$items): ?>
                <p class="empty">No reports submitted yet.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <p class="record">
                        <b><?= e($item['issue_type']) ?></b> · <?= e($item['purok']) ?>, <?= e($item['street']) ?>
                        <small><?= e($item['status']) ?> · <?= e($item['created_at']) ?></small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>
        </article>

        <article class="module-card" id="medical">
            <h2>Medical Assistance</h2>
            <h3>Health Center Schedule</h3>

            <?php
            $items = rows(
                $pdo,
                'SELECT day_of_week, opens_at, closes_at, status_note
                 FROM healthcenter_schedule
                 ORDER BY FIELD(day_of_week,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">Schedule has not been posted yet.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <p class="record">
                        <b><?= e($item['day_of_week']) ?></b> ·
                        <?= e($item['opens_at'] ?: 'Closed') ?> – <?= e($item['closes_at'] ?: 'Closed') ?>
                        <small><?= e($item['status_note']) ?></small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>

            <h3>Medicine Availability</h3>
            <?php
            $items = rows(
                $pdo,
                'SELECT medicine_name, quantity_available, unit, availability_note
                 FROM medicines ORDER BY medicine_name'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">No medicine availability information has been posted.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <p class="record">
                        <b><?= e($item['medicine_name']) ?></b> ·
                        <?= e($item['quantity_available']) ?> <?= e($item['unit']) ?>
                        <small><?= e($item['availability_note']) ?></small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <details>
                    <summary>Admin: update medical information</summary>
                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="health_schedule">
                        <label>Day
                            <select name="day_of_week">
                                <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                    <option><?= e($d) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Opens at<input type="time" name="opens_at"></label>
                        <label>Closes at<input type="time" name="closes_at"></label>
                        <label>Note<input name="status_note"></label>
                        <button class="primary-button">Save schedule</button>
                    </form>

                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="medicine">
                        <label>Medicine name<input name="medicine_name" required></label>
                        <label>Quantity<input type="number" name="quantity_available" min="0" required></label>
                        <label>Unit<input name="unit" value="pcs"></label>
                        <label>Availability note<input name="availability_note"></label>
                        <button class="primary-button">Save medicine</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>

        <article class="module-card" id="announcements">
            <h2>Announcements</h2>
            <p>Official notices and community updates.</p>

            <?php
            $items = rows(
                $pdo,
                'SELECT title, content, publish_at, created_at
                 FROM announcements
                 ORDER BY COALESCE(publish_at, created_at) DESC'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">There are no announcements yet.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="record">
                        <b><?= e($item['title']) ?></b>
                        <p><?= nl2br(e($item['content'])) ?></p>
                        <small><?= e($item['publish_at'] ?: $item['created_at']) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <details>
                    <summary>Admin: publish announcement</summary>
                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="announcement">
                        <label>Title<input name="title" required></label>
                        <label>Announcement<textarea name="content" rows="4" required></textarea></label>
                        <label>Publish date/time<input type="datetime-local" name="publish_at"></label>
                        <button class="primary-button">Publish</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>

        <article class="module-card" id="projects">
            <h2>Project Disclosure</h2>
            <p>Barangay projects, proponents, schedules, budgets, and locations.</p>

            <?php
            $items = rows(
                $pdo,
                'SELECT project_name, contractor, start_date, end_date, allocated_budget,
                        purok, street, description
                 FROM projects ORDER BY created_at DESC'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">No project disclosures have been posted.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="record">
                        <b><?= e($item['project_name']) ?></b>
                        <p><?= e($item['description']) ?></p>
                        <small>
                            Contractor/Proponent: <?= e($item['contractor']) ?> ·
                            <?= e($item['start_date']) ?> to <?= e($item['end_date']) ?> ·
                            Budget: ₱<?= number_format((float)$item['allocated_budget'], 2) ?> ·
                            <?= e($item['purok']) ?>, <?= e($item['street']) ?>
                        </small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <details>
                    <summary>Admin: add project</summary>
                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="project">
                        <label>Project name<input name="project_name" required></label>
                        <label>Contractor / proponent<input name="contractor"></label>
                        <label>Start date<input type="date" name="start_date"></label>
                        <label>End date<input type="date" name="end_date"></label>
                        <label>Allocated budget (PHP)<input type="number" name="allocated_budget" min="0" step="0.01"></label>
                        <label>Purok<input name="purok"></label>
                        <label>Street<input name="street"></label>
                        <label>Description<textarea name="description" rows="3"></textarea></label>
                        <button class="primary-button">Save project</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>

        <article class="module-card" id="offices">
            <h2>Barangay Offices</h2>

            <?php
            $officeNames = [
                'Sangguniang Kabataan',
                'Lupon ng Barangay',
                'Office of Secretary',
                'Office of Barangay Chairman',
                'Office of Kagawads',
                'Office of Public Police Officer',
                'Office of Gender and Development',
                'Barangay Environment and Natural Resources Office'
            ];

            $items = rows(
                $pdo,
                'SELECT office_name, description, contact_details, office_hours
                 FROM barangay_offices ORDER BY office_name'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">Office details have not been added yet.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <p class="record">
                        <b><?= e($item['office_name']) ?></b>
                        <small>
                            <?= e($item['description']) ?>
                            <?= e($item['contact_details']) ?>
                            <?= e($item['office_hours']) ?>
                        </small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <details>
                    <summary>Admin: add office details</summary>
                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="office">
                        <label>Office
                            <select name="office_name">
                                <?php foreach ($officeNames as $office): ?>
                                    <option><?= e($office) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Description<input name="description"></label>
                        <label>Contact details<input name="contact_details"></label>
                        <label>Office hours<input name="office_hours"></label>
                        <button class="primary-button">Save office</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>

        <article class="module-card" id="profile">
            <h2>Resident Profiling</h2>
            <p>Keep your resident information updated. This information is private and should only be accessible to authorized personnel.</p>

            <?php
            $profile = rows($pdo, 'SELECT * FROM residents WHERE user_id=? LIMIT 1', [$uid]);
            $profile = $profile[0] ?? [];
            ?>

            <form method="post" class="data-form">
                <input type="hidden" name="action" value="resident_profile">

                <label>Full name<input value="<?= e($_SESSION['user']['name']) ?>" disabled></label>
                <label>Date of birth<input type="date" name="date_of_birth" value="<?= e($profile['date_of_birth'] ?? '') ?>"></label>
                <label>Place of birth<input name="place_of_birth" value="<?= e($profile['place_of_birth'] ?? '') ?>"></label>
                <label>Years of residency<input type="number" name="years_of_residency" min="0" value="<?= e($profile['years_of_residency'] ?? '') ?>"></label>
                <label>Occupation<input name="occupation" value="<?= e($profile['occupation'] ?? '') ?>"></label>

                <label>Civil status
                    <select name="civil_status">
                        <option value="">Select</option>
                        <?php foreach (['Single','Married','Widowed','Separated'] as $s): ?>
                            <option <?= (($profile['civil_status'] ?? '') === $s) ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>Nationality<input name="nationality" value="<?= e($profile['nationality'] ?? 'Filipino') ?>"></label>
                <label>Education level / grade level<input name="education_level" value="<?= e($profile['education_level'] ?? '') ?>" placeholder="Below 18: grade level; 18+: college level/year graduated"></label>
                <button class="primary-button">Save my profile</button>
            </form>
        </article>

        <article class="module-card" id="hotlines">
            <h2>Emergency Hotlines</h2>
            <p>Use verified contact numbers posted by the barangay.</p>

            <?php
            $items = rows(
                $pdo,
                'SELECT agency_name, phone_number, details
                 FROM emergency_hotlines ORDER BY agency_name'
            );
            ?>

            <?php if (!$items): ?>
                <p class="empty">
                    Emergency hotline numbers have not yet been added.
                    Please contact the barangay office for verified numbers.
                </p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <p class="record">
                        <b><?= e($item['agency_name']) ?></b>
                        <small>
                            <a class="phone-link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $item['phone_number'])) ?>">
                                <?= e($item['phone_number']) ?>
                            </a>
                            · <?= e($item['details']) ?>
                        </small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <details>
                    <summary>Admin: add hotline</summary>
                    <form method="post" class="data-form">
                        <input type="hidden" name="action" value="hotline">
                        <label>Agency / service<input name="agency_name" required></label>
                        <label>Phone number<input name="phone_number" required></label>
                        <label>Details<input name="details"></label>
                        <button class="primary-button">Save hotline</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>

    </section>
</main>

<footer class="site-footer">
    <div>
        <h2>BARANGAY E-SERVICES MANAGEMENT SYSTEM<br>FOR BARANGAY SEVARIEL</h2>
        <p>All rights reserved to the proponents of this website.</p>
    </div>
    <div>
        <p>This system was developed as a requirement project for Interactive Programming Technologies 1.</p>
        <p>Binangonan, Rizal, Philippines.</p>
    </div>
    <img src="assets/download.png" alt="Barangay Sevariel Seal">
</footer>

<?php endif; ?>

<script src="Script.js"></script>
</body>
</html>
