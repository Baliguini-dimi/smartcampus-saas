<?php
/**
 * SmartCampus — Helpers globaux
 * Fonctions disponibles dans toute l'application
 */

// ─── Environnement ────────────────────────────────────────────────────────────

function env(string $key, mixed $default = null): mixed
{
    return \Env::get($key, $default);
}

// ─── Sécurité ─────────────────────────────────────────────────────────────────

function escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function e(?string $value): string
{
    return escape($value);
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

function csrf_verify(string $token): bool
{
    return isset($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
}

// ─── URLs & Routing ───────────────────────────────────────────────────────────

function url(string $path = ''): string
{
    $base = rtrim(env('APP_URL', ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function back(): void
{
    redirect($_SERVER['HTTP_REFERER'] ?? '/');
}

// ─── Auth ─────────────────────────────────────────────────────────────────────

function auth(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function auth_role(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function tenant_id(): int
{
    return (int) ($_SESSION['tenant_id'] ?? 0);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function has_role(string $role): bool
{
    return auth_role() === $role;
}

function has_any_role(array $roles): bool
{
    return in_array(auth_role(), $roles, true);
}

// ─── Flash messages ───────────────────────────────────────────────────────────

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

function get_flash(string $type): ?string
{
    $msg = $_SESSION['_flash'][$type] ?? null;
    unset($_SESSION['_flash'][$type]);
    return $msg;
}

function has_flash(string $type): bool
{
    return isset($_SESSION['_flash'][$type]);
}

/**
 * Affiche les messages flash HTML
 */
function flash_messages(): string
{
    $types = ['success', 'error', 'warning', 'info'];
    $icons = [
        'success' => 'fa-check-circle',
        'error'   => 'fa-times-circle',
        'warning' => 'fa-exclamation-triangle',
        'info'    => 'fa-info-circle',
    ];
    $html = '';

    foreach ($types as $type) {
        $msg = get_flash($type);
        if ($msg) {
            $icon = $icons[$type] ?? 'fa-bell';
            $html .= sprintf(
                '<div class="alert alert-%s alert-dismissible fade show" role="alert">'
                . '<i class="fas %s me-2"></i>%s'
                . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
                . '</div>',
                e($type), $icon, e($msg)
            );
        }
    }

    return $html;
}

// ─── Formatage ────────────────────────────────────────────────────────────────

function format_date(string $date, string $format = 'd/m/Y'): string
{
    return date($format, strtotime($date));
}

function format_datetime(string $date): string
{
    return date('d/m/Y à H:i', strtotime($date));
}

function time_ago(string $date): string
{
    $diff = time() - strtotime($date);

    return match (true) {
        $diff < 60     => "À l'instant",
        $diff < 3600   => floor($diff / 60) . ' min',
        $diff < 86400  => floor($diff / 3600) . 'h',
        $diff < 604800 => floor($diff / 86400) . 'j',
        default        => format_date($date),
    };
}

function format_money(float $amount, string $currency = 'FCFA'): string
{
    return number_format($amount, 0, ',', ' ') . ' ' . $currency;
}

function format_note(mixed $score): string
{
    if ($score === null || $score === '') return '—';
    return number_format((float) $score, 2, ',', '');
}

function mention(float $moyenne): string
{
    return match (true) {
        $moyenne >= 16 => 'Très Bien',
        $moyenne >= 14 => 'Bien',
        $moyenne >= 12 => 'Assez Bien',
        $moyenne >= 10 => 'Passable',
        default        => 'Insuffisant',
    };
}

function mention_badge(float $moyenne): string
{
    $class = match (true) {
        $moyenne >= 16 => 'success',
        $moyenne >= 14 => 'info',
        $moyenne >= 12 => 'primary',
        $moyenne >= 10 => 'warning',
        default        => 'danger',
    };
    return '<span class="badge bg-' . $class . '">' . mention($moyenne) . '</span>';
}

function grade_letter(float $score): string
{
    return match (true) {
        $score >= 18 => 'A+',
        $score >= 16 => 'A',
        $score >= 14 => 'B+',
        $score >= 12 => 'B',
        $score >= 10 => 'C',
        default      => 'F',
    };
}

function status_badge(string $status): string
{
    $map = [
        'active'    => ['label' => 'Actif',     'class' => 'success'],
        'inactive'  => ['label' => 'Inactif',   'class' => 'secondary'],
        'suspended' => ['label' => 'Suspendu',  'class' => 'warning'],
        'graduated' => ['label' => 'Diplômé',   'class' => 'info'],
        'trial'     => ['label' => 'Essai',     'class' => 'warning'],
        'pro'       => ['label' => 'Pro',        'class' => 'primary'],
        'premium'   => ['label' => 'Premium',   'class' => 'success'],
        'expired'   => ['label' => 'Expiré',    'class' => 'danger'],
        'cancelled' => ['label' => 'Annulé',    'class' => 'danger'],
    ];

    $info = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'secondary'];
    return '<span class="badge bg-' . $info['class'] . '">' . $info['label'] . '</span>';
}

// ─── Pagination ───────────────────────────────────────────────────────────────

function paginate_links(int $total, int $perPage, int $currentPage, string $url): string
{
    $totalPages = (int) ceil($total / $perPage);
    if ($totalPages <= 1) return '';

    $html = '<nav><ul class="pagination pagination-sm mb-0">';

    // Précédent
    $prevClass = $currentPage <= 1 ? 'disabled' : '';
    $prevUrl   = $currentPage > 1 ? $url . '?page=' . ($currentPage - 1) : '#';
    $html .= "<li class=\"page-item $prevClass\"><a class=\"page-link\" href=\"$prevUrl\">‹</a></li>";

    // Pages
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        $active   = $i === $currentPage ? 'active' : '';
        $pageUrl  = $url . '?page=' . $i;
        $html .= "<li class=\"page-item $active\"><a class=\"page-link\" href=\"$pageUrl\">$i</a></li>";
    }

    // Suivant
    $nextClass = $currentPage >= $totalPages ? 'disabled' : '';
    $nextUrl   = $currentPage < $totalPages ? $url . '?page=' . ($currentPage + 1) : '#';
    $html .= "<li class=\"page-item $nextClass\"><a class=\"page-link\" href=\"$nextUrl\">›</a></li>";

    $html .= '</ul></nav>';
    return $html;
}

// ─── Fichiers & Uploads ───────────────────────────────────────────────────────

function upload_file(array $file, string $folder = 'uploads', array $allowedTypes = []): string|false
{
    $allowed = $allowedTypes ?: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; // 5 MB

    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > $maxSize) return false;
    if (!in_array($file['type'], $allowed, true)) return false;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = bin2hex(random_bytes(16)) . '.' . strtolower($ext);
    $dir      = ROOT . '/storage/uploads/' . $folder . '/';

    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $dest = $dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;

    return 'storage/uploads/' . $folder . '/' . $filename;
}

// ─── Divers ───────────────────────────────────────────────────────────────────

function dd(mixed ...$vars): void
{
    echo '<pre style="background:#1e1e2e;color:#cdd6f4;padding:16px;border-radius:8px;font-size:13px;overflow:auto">';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
    exit;
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $view = ROOT . "/resources/views/errors/{$code}.php";
    if (file_exists($view)) require $view;
    else echo "<h1>Erreur {$code}</h1><p>{$message}</p>";
    exit;
}

function str_limit(string $text, int $limit = 100, string $end = '...'): string
{
    if (mb_strlen($text) <= $limit) return $text;
    return mb_substr($text, 0, $limit) . $end;
}

function active_route(string $path): string
{
    $current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return str_contains($current, $path) ? 'active' : '';
}

function app_name(): string
{
    return env('APP_NAME', 'SmartCampus');
}
