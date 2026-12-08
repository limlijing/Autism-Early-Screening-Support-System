<?php
/*
 * functions.php  -  small helper functions used by many pages.
 * Each function has a comment that says what it does.
 */

// 1. Make text safe to print in HTML (stops people from injecting <script> tags).
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// 2. Run a SELECT that returns ONE value, e.g. a COUNT(*).
function dbValue(PDO $pdo, string $sql, array $params = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// 3. Run a SELECT that returns MANY rows (a list).
function dbRows(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 4. Run a SELECT that returns ONE row (or null if nothing is found).
function dbRow(PDO $pdo, string $sql, array $params = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

// 5. Coloured label for a risk level (Low = green, Moderate = yellow, High = red).
function riskBadge($level): string
{
    $colours = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
    $colour  = $colours[$level] ?? 'secondary';
    return '<span class="badge text-bg-' . $colour . '">' . e($level) . '</span>';
}

// 5b. Length of a text. Uses mb_strlen when it exists (counts letters correctly),
//     otherwise strlen, so the code works on every PHP installation.
function textLength($text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
}

// 6. Check that a text such as "2026-11-30" is a real date.
function isValidDate($text): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$text);
    return $d && $d->format('Y-m-d') === $text;
}

// 7. Flash messages: a message that is shown once on the next page (green/red box).
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function showFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $flash) {
        echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show" role="alert">'
           . e($flash['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);   // show only once
}

// 8. CSRF protection: every form carries a secret token so other websites cannot
//    submit our forms for the administrator.
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfCheck(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid form token. Please go back, refresh the page and try again.');
    }
}
