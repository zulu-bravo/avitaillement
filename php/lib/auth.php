<?php
declare(strict_types=1);

require_once __DIR__ . '/queries.php';

function ownerCookieName(string $slug): string {
    return 'avit_owner_' . preg_replace('/[^a-z0-9-]/', '', $slug);
}

function isOwner(array $trip): bool {
    $tok = $_COOKIE[ownerCookieName($trip['slug'])] ?? '';
    return is_string($tok)
        && $tok !== ''
        && (string) $trip['ownerToken'] !== ''
        && hash_equals((string) $trip['ownerToken'], $tok);
}

function grantOwner(array $trip): void {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(ownerCookieName($trip['slug']), (string) $trip['ownerToken'], [
        'expires'  => time() + 31536000, // 1 an
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
}

function clearOwner(array $trip): void {
    setcookie(ownerCookieName($trip['slug']), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// True si la sortie n'a pas encore de PIN : elle est "réclamable" par le 1er
// visiteur qui s'identifie comme organisateur (utile pour les sorties créées
// avant l'ajout de l'auth, ou pour récupérer l'accès tant qu'aucun PIN n'est posé).
function isClaimable(array $trip): bool {
    return empty($trip['ownerPinHash']);
}

function requireOwnerBySlug(string $slug): array {
    $trip = tripBySlug($slug);
    if (!$trip) { http_response_code(404); exit('Sortie introuvable'); }
    if (!isOwner($trip)) {
        http_response_code(403);
        exit("Action réservée à l'organisateur de la sortie.");
    }
    return $trip;
}
