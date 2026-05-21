<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
    }
    $dbPath = $dataDir . '/avitaillement.sqlite';
    $isNew = !file_exists($dbPath);

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    if ($isNew) {
        $schema = file_get_contents(__DIR__ . '/schema.sql');
        $pdo->exec($schema);
    } else {
        migrate($pdo);
    }
    return $pdo;
}

// Migrations idempotentes pour les bases déjà créées (avant ajout de l'auth)
function migrate(PDO $pdo): void {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS Purchased (
            tripId TEXT NOT NULL REFERENCES Trip(id) ON DELETE CASCADE,
            itemKey TEXT NOT NULL,
            purchasedAt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (tripId, itemKey)
        )'
    );

    $cols = [];
    foreach ($pdo->query('PRAGMA table_info(Trip)') as $c) {
        $cols[$c['name']] = true;
    }
    if (!isset($cols['ownerToken'])) {
        // Sorties créées avant l'auth : on génère un token et on l'expose une
        // seule fois pour permettre de "réclamer" l'admin (voir bannière).
        $pdo->exec("ALTER TABLE Trip ADD COLUMN ownerToken TEXT NOT NULL DEFAULT ''");
        $stmt = $pdo->query('SELECT id FROM Trip WHERE ownerToken = ""');
        $upd = $pdo->prepare('UPDATE Trip SET ownerToken = ? WHERE id = ?');
        foreach ($stmt->fetchAll() as $row) {
            $upd->execute([bin2hex(random_bytes(16)), $row['id']]);
        }
    }
    if (!isset($cols['ownerPinHash'])) {
        $pdo->exec('ALTER TABLE Trip ADD COLUMN ownerPinHash TEXT');
    }
}

function cuid(): string {
    // Identifiant court, lexicographique, sans collision en pratique
    return 'c' . dechex((int) (microtime(true) * 1000)) . bin2hex(random_bytes(6));
}
