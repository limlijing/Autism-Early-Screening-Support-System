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

// 9. The two tabs at the top of the Report Management pages (same as the Figma design):
//    [Account Management]  [Statistics]
function reportTabs(string $active): void
{
    $tabs = [
        'accounts'   => ['accounts.php',  'Account Management'],
        'statistics' => ['dashboard.php', 'Statistics'],
    ];
    echo '<div class="mb-3 d-flex gap-2 no-print">';
    foreach ($tabs as $key => [$link, $label]) {
        $class = ($key === $active)
            ? 'btn btn-light border border-dark rounded-pill px-4'
            : 'btn btn-link text-dark text-decoration-none px-4';
        echo '<a href="' . e($link) . '" class="' . $class . '">' . e($label) . '</a>';
    }
    echo '</div>';
}

// 10. Hide most of a MyKid number: 240310101234 becomes ********1234.
//     The administrator can view records but does not need to see the full ID number.
function maskMykad($value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '-';
    }
    $length = strlen($value);
    return str_repeat('*', max(0, $length - 4)) . substr($value, -4);
}

// 11. Age as text, for example "2 years 3 months".
function ageText($dateOfBirth): string
{
    if (!$dateOfBirth || !isValidDate($dateOfBirth)) {
        return '-';
    }
    $diff = (new DateTime($dateOfBirth))->diff(new DateTime('today'));
    return $diff->y . ' year(s) ' . $diff->m . ' month(s)';
}

// 12. First letter of a name (works with or without the mbstring extension).
function mb_substr_safe($text): string
{
    $text = trim((string)$text);
    if ($text === '') {
        return '?';
    }
    return strtoupper(function_exists('mb_substr') ? mb_substr($text, 0, 1) : substr($text, 0, 1));
}
