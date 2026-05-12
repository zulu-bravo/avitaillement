<?php
declare(strict_types=1);

const AISLES = [
    'Fruits & légumes',
    'Boucherie',
    'Poissonnerie',
    'Crèmerie',
    'Boulangerie',
    'Épicerie salée',
    'Épicerie sucrée',
    'Surgelés',
    'Boissons',
    'Hygiène',
    'Autre',
];

const UNITS = ['g', 'kg', 'ml', 'L', 'pièce', 'tranche', 'boîte', 'paquet', 'bouteille'];

function h(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    return substr($s, 0, 40);
}

function randomSlugSuffix(): string {
    return substr(bin2hex(random_bytes(3)), 0, 4);
}

function eachDay(string $startIso, string $endIso): array {
    $days = [];
    $start = new DateTimeImmutable($startIso, new DateTimeZone('UTC'));
    $end = new DateTimeImmutable($endIso, new DateTimeZone('UTC'));
    $cur = $start;
    while ($cur <= $end) {
        $days[] = $cur->format('Y-m-d');
        $cur = $cur->modify('+1 day');
    }
    return $days;
}

function formatDay(string $iso): string {
    $dt = new DateTimeImmutable($iso . ' 00:00:00 UTC');
    $weekdays = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return sprintf(
        '%s %s %s',
        $weekdays[(int) $dt->format('w')],
        $dt->format('d'),
        $months[(int) $dt->format('n') - 1]
    );
}

function formatQty(float $qty, string $unit): string {
    $rounded = round($qty * 100) / 100;
    return rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.') . ' ' . $unit;
}

function purchaseKey(string $aisle, string $ingredient, string $unit): string {
    return $aisle . '||' . mb_strtolower($ingredient) . '|' . $unit;
}

function csrfToken(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function checkCsrf(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(400);
        exit('Bad CSRF token');
    }
}

function basePath(): string {
    // Détecte le préfixe d'URL si l'app est dans un sous-dossier
    static $base = null;
    if ($base !== null) return $base;
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($base === '.' || $base === '/') $base = '';
    return $base;
}

function url(string $path = ''): string {
    if ($path !== '' && $path[0] !== '/') $path = '/' . $path;
    return basePath() . $path;
}

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

function currentPath(): string {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $base = basePath();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return $uri === '' ? '/' : $uri;
}
