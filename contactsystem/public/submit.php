<?php
session_start();

header('Content-Type: application/json');

// ─── DEBUG MODE ────────────────────────────────────────────────────────────────
// Set to false in production
define('DEBUG_MODE', true);

// ─── Helpers ───────────────────────────────────────────────────────────────────

function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function respond(string $status, string $message, array $extras = [], int $httpCode = 200): never {
    http_response_code($httpCode);
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extras));
    exit;
}

function respond_error(string $message, array $errors = [], int $httpCode = 400): never {
    respond('error', $message, ['errors' => $errors], $httpCode);
}

function respond_success(string $message): never {
    respond('success', $message);
}

// ─── Rate limiting (5 per IP per 15 minutes, session-based) ───────────────────

$rateKey    = 'contact_rate_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$rateLimit  = 5;
$rateWindow = 900;

$attempts    = (int)($_SESSION[$rateKey]['count'] ?? 0);
$windowStart = (int)($_SESSION[$rateKey]['start'] ?? 0);

if (time() - $windowStart > $rateWindow) {
    $_SESSION[$rateKey] = ['count' => 1, 'start' => time()];
} elseif ($attempts >= $rateLimit) {
    respond_error('Too many submissions. Please wait a few minutes before trying again.', [], 429);
} else {
    $_SESSION[$rateKey]['count']++;
}

// ─── Method guard ──────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_error('Invalid request method.', [], 405);
}

// ─── Checkpoint helper: logs progress so we can see exactly where it dies ──────

$checkpoint = 'start';

function checkpoint(string $label): void {
    global $checkpoint;
    $checkpoint = $label;
    if (DEBUG_MODE) {
        error_log('[ContactForm:checkpoint] ' . $label);
    }
}

// ─── Main ──────────────────────────────────────────────────────────────────────

try {

    // ── Load dependencies ──────────────────────────────────────────────────────

    checkpoint('loading: database.php');
    if (!file_exists('../app/config/database.php'))
        throw new RuntimeException('File not found: ../app/config/database.php');
    require_once '../app/config/database.php';

    checkpoint('loading: csrf.php');
    if (!file_exists('../app/helpers/csrf.php'))
        throw new RuntimeException('File not found: ../app/helpers/csrf.php');
    require_once '../app/helpers/csrf.php';

    checkpoint('loading: Model.php');
    if (!file_exists('../app/core/Model.php'))
        throw new RuntimeException('File not found: ../app/core/Model.php');
    require_once '../app/core/Model.php';

    checkpoint('loading: Contact.php');
    if (!file_exists('../app/models/Contact.php'))
        throw new RuntimeException('File not found: ../app/models/Contact.php');
    require_once '../app/models/Contact.php';

    checkpoint('loading: ActivityLog.php');
    if (!file_exists('../app/models/ActivityLog.php'))
        throw new RuntimeException('File not found: ../app/models/ActivityLog.php');
    require_once '../app/models/ActivityLog.php';

    checkpoint('loading: ContactController.php');
    if (!file_exists('../app/controllers/ContactController.php'))
        throw new RuntimeException('File not found: ../app/controllers/ContactController.php');
    require_once '../app/controllers/ContactController.php';

    checkpoint('loading: mail.php');
    if (!file_exists('../app/config/mail.php'))
        throw new RuntimeException('File not found: ../app/config/mail.php');
    require_once '../app/config/mail.php';

    // ── 1. CSRF ────────────────────────────────────────────────────────────────

    checkpoint('csrf_check');

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (empty($csrfToken)) {
        respond_error('Security token missing. Please refresh the page and try again.', [], 403);
    }

    // Guard: CSRF::verify() might not exist or might throw — handle both
    if (!method_exists('CSRF', 'validate')) {
        throw new RuntimeException('CSRF::validate() method does not exist. Check csrf.php.');
    }

    if (!CSRF::validate($csrfToken)) {
        respond_error('Invalid security token. Please refresh the page and try again.', [], 403);
    }

    // ── 2. reCAPTCHA v3 ────────────────────────────────────────────────────────

    checkpoint('recaptcha');

    $recaptchaToken = $_POST['recaptcha_token'] ?? '';

    if (empty($recaptchaToken)) {
        respond_error('Security validation token missing. Please try again.');
    }

    $secretKey  = '6LfvDvUsAAAAAFpvO-_y4jxR59mSjWIV3t8O7W8s';
    $verifyUrl  = 'https://www.google.com/recaptcha/api/siteverify';
    $captchaRaw = @file_get_contents($verifyUrl . '?secret=' . $secretKey . '&response=' . urlencode($recaptchaToken));

    if ($captchaRaw === false) {
        // file_get_contents failed — likely allow_url_fopen is off; try curl
        if (function_exists('curl_init')) {
            $ch = curl_init($verifyUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => ['secret' => $secretKey, 'response' => $recaptchaToken],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            $captchaRaw = curl_exec($ch);
            $curlError  = curl_error($ch);
            curl_close($ch);

            if ($captchaRaw === false || $captchaRaw === '') {
                throw new RuntimeException('reCAPTCHA cURL request failed: ' . $curlError);
            }
        } else {
            throw new RuntimeException('Cannot reach reCAPTCHA server: allow_url_fopen is off and cURL is unavailable.');
        }
    }

    $captchaResult = json_decode($captchaRaw, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('reCAPTCHA response JSON decode failed: ' . json_last_error_msg());
    }

    if (
        empty($captchaResult['success'])
        || ($captchaResult['score']  ?? 0)  < 0.5
        || ($captchaResult['action'] ?? '') !== 'contact_submit'
    ) {
        respond_error('Spam activity detected. Verification failed.');
    }

    // ── 3. Honeypot ────────────────────────────────────────────────────────────

    checkpoint('honeypot');

    if (!empty($_POST['website'])) {
        respond_success('Your message has been sent. We\'ll be in touch soon!');
    }

    // ── 4. Sanitise ────────────────────────────────────────────────────────────

    checkpoint('sanitise');

    $data = [
        'name'    => sanitize($_POST['name']    ?? ''),
        'email'   => sanitize($_POST['email']   ?? ''),
        'phone'   => sanitize($_POST['phone']   ?? ''),
        'subject' => sanitize($_POST['subject'] ?? ''),
        'message' => sanitize($_POST['message'] ?? ''),
    ];

    // ── 5. Validation ──────────────────────────────────────────────────────────

    checkpoint('validation');

    $errors = [];

    // Name
    if ($data['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($data['name']) < 2) {
        $errors['name'] = 'Name must be at least 2 characters.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Name must not exceed 100 characters.';
    } elseif (!preg_match('/^[\p{L}\s\-\'\.]+$/u', $data['name'])) {
        $errors['name'] = 'Name contains invalid characters.';
    }

    // Email
    if ($data['email'] === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } elseif (mb_strlen($data['email']) > 254) {
        $errors['email'] = 'Email address is too long.';
    }

    // Phone
    if ($data['phone'] === '') {
        $errors['phone'] = 'Phone number is required.';
    } elseif (!preg_match('/^[\+]?[\d\s\-\(\)]{7,20}$/', $data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }

    // Subject
    if ($data['subject'] === '') {
        $errors['subject'] = 'Subject is required.';
    } elseif (mb_strlen($data['subject']) < 3) {
        $errors['subject'] = 'Subject must be at least 3 characters.';
    } elseif (mb_strlen($data['subject']) > 150) {
        $errors['subject'] = 'Subject must not exceed 150 characters.';
    }

    // Message
    if ($data['message'] === '') {
        $errors['message'] = 'Message is required.';
    } elseif (mb_strlen($data['message']) < 10) {
        $errors['message'] = 'Message must be at least 10 characters.';
    } elseif (mb_strlen($data['message']) > 5000) {
        $errors['message'] = 'Message must not exceed 5000 characters.';
    }

    if (!empty($errors)) {
        respond_error(reset($errors), $errors, 422);
    }

    // ── 6. Database ────────────────────────────────────────────────────────────

    checkpoint('database_connect');

    if (!class_exists('Database')) {
        throw new RuntimeException('Class Database not found. Check database.php.');
    }

    $db = (new Database())->getConnection();

    if (!$db) {
        throw new RuntimeException('Database::getConnection() returned null/false. Check DB credentials.');
    }

    // ── 7. Controller ──────────────────────────────────────────────────────────

    checkpoint('controller_init');

    if (!class_exists('ContactController')) {
        throw new RuntimeException('Class ContactController not found. Check ContactController.php.');
    }

    // Merge sanitised data back into $_POST so the controller reads clean values
    $_POST = array_merge($_POST, $data);

    $controller = new ContactController(
        new Contact($db),
        new ActivityLog($db)
    );

    checkpoint('controller_submit');

    ob_start();
    $result = $controller->submit();
    ob_end_clean();

    checkpoint('done');

    if (is_array($result)) {
        http_response_code(200);
        echo json_encode($result);
        exit;
    }

    respond_success('Your message has been sent. We\'ll be in touch soon!');

} catch (Throwable $e) {

    $debugMessage = sprintf(
        '[ContactForm] checkpoint=%s | %s: %s in %s:%d',
        $checkpoint,
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    );

    error_log($debugMessage);

    // In DEBUG_MODE: expose the real error in the JSON response so you can see
    // it in the browser Network tab without digging into server logs.
    // Set DEBUG_MODE to false before going live.
    $userMessage = DEBUG_MODE
        ? '[DEBUG] ' . $checkpoint . ' → ' . $e->getMessage()
        : 'Something went wrong on our end. Please try again shortly.';

    respond_error($userMessage, [], 500);
}