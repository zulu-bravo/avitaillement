<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';
require_once __DIR__ . '/auth.php';

function actionCreateTrip(): never {
    checkCsrf();
    $name = trim((string) ($_POST['name'] ?? '')) ?: 'Sortie sans nom';
    $start = (string) ($_POST['startDate'] ?? '');
    $end = (string) ($_POST['endDate'] ?? '');
    if (!$start || !$end) { http_response_code(400); exit('Dates requises'); }
    if ($end < $start) { http_response_code(400); exit('La date de fin doit être après la date de début'); }

    $base = slugify($name) ?: 'sortie';
    $slug = $base . '-' . randomSlugSuffix();
    for ($i = 0; $i < 5; $i++) {
        $stmt = db()->prepare('SELECT 1 FROM Trip WHERE slug = ?');
        $stmt->execute([$slug]);
        if (!$stmt->fetchColumn()) break;
        $slug = $base . '-' . randomSlugSuffix();
    }

    $ownerToken = bin2hex(random_bytes(16));
    $pin = preg_replace('/\D/', '', (string) ($_POST['pin'] ?? ''));
    $pinHash = ($pin !== '' && strlen($pin) >= 4) ? password_hash($pin, PASSWORD_DEFAULT) : null;

    $id = cuid();
    db()->prepare('INSERT INTO Trip(id, slug, name, startDate, endDate, ownerToken, ownerPinHash) VALUES (?,?,?,?,?,?,?)')
        ->execute([$id, $slug, $name, $start, $end, $ownerToken, $pinHash]);

    foreach ([
        ['Petit-déjeuner', '🥐'],
        ['Snacks & en-cas', '🍪'],
        ['Apéro', '🍷'],
        ['Boissons', '🥤'],
    ] as [$cname, $icon]) {
        db()->prepare('INSERT INTO Category(id, tripId, name, icon) VALUES (?,?,?,?)')
            ->execute([cuid(), $id, $cname, $icon]);
    }

    // Le créateur devient organisateur sur cet appareil
    grantOwner(['slug' => $slug, 'ownerToken' => $ownerToken]);
    redirect('/t/' . $slug . '?created=1');
}

// --- Espace organisateur ----------------------------------------------------

function actionAdminLogin(string $slug): never {
    checkCsrf();
    $trip = tripBySlug($slug);
    if (!$trip) { http_response_code(404); exit('Sortie introuvable'); }
    $pin = preg_replace('/\D/', '', (string) ($_POST['pin'] ?? ''));
    if (!empty($trip['ownerPinHash']) && $pin !== '' && password_verify($pin, $trip['ownerPinHash'])) {
        grantOwner($trip);
        redirect('/t/' . $slug);
    }
    redirect('/t/' . $slug . '/admin?err=1');
}

function actionAdminClaim(string $slug): never {
    checkCsrf();
    $trip = tripBySlug($slug);
    if (!$trip) { http_response_code(404); exit('Sortie introuvable'); }
    // Réclamable uniquement si aucun PIN n'a été défini
    if (isClaimable($trip)) {
        grantOwner($trip);
        redirect('/t/' . $slug . '?claimed=1');
    }
    redirect('/t/' . $slug . '/admin?err=1');
}

function actionAdminSetPin(string $slug): never {
    $trip = requireOwnerBySlug($slug);
    checkCsrf();
    $pin = preg_replace('/\D/', '', (string) ($_POST['pin'] ?? ''));
    if ($pin === '') {
        // Retirer le PIN
        db()->prepare('UPDATE Trip SET ownerPinHash = NULL WHERE id = ?')->execute([$trip['id']]);
    } elseif (strlen($pin) >= 4) {
        db()->prepare('UPDATE Trip SET ownerPinHash = ? WHERE id = ?')
            ->execute([password_hash($pin, PASSWORD_DEFAULT), $trip['id']]);
    }
    redirect('/t/' . $slug);
}

function actionAdminLogout(string $slug): never {
    checkCsrf();
    $trip = tripBySlug($slug);
    if ($trip) clearOwner($trip);
    redirect('/t/' . $slug);
}

function actionEditTrip(string $slug): never {
    $trip = requireOwnerBySlug($slug);
    checkCsrf();
    $name = trim((string) ($_POST['name'] ?? '')) ?: $trip['name'];
    $start = (string) ($_POST['startDate'] ?? $trip['startDate']);
    $end = (string) ($_POST['endDate'] ?? $trip['endDate']);
    if ($end < $start) { http_response_code(400); exit('La date de fin doit être après la date de début'); }
    db()->prepare('UPDATE Trip SET name = ?, startDate = ?, endDate = ? WHERE id = ?')
        ->execute([$name, $start, $end, $trip['id']]);
    redirect('/t/' . $slug);
}

function actionDeleteTrip(string $slug): never {
    $trip = requireOwnerBySlug($slug);
    checkCsrf();
    db()->prepare('DELETE FROM Trip WHERE id = ?')->execute([$trip['id']]);
    clearOwner($trip);
    redirect('/');
}

function tripIdFromSlug(string $slug): string {
    $stmt = db()->prepare('SELECT id FROM Trip WHERE slug = ?');
    $stmt->execute([$slug]);
    $id = $stmt->fetchColumn();
    if (!$id) { http_response_code(404); exit('Sortie introuvable'); }
    return (string) $id;
}

function actionAddParticipant(string $slug): never {
    $trip = requireOwnerBySlug($slug);
    checkCsrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') redirect('/t/' . $slug . '/participants');
    $tripId = $trip['id'];

    $pid = cuid();
    db()->prepare('INSERT INTO Participant(id, tripId, name, diet) VALUES (?,?,?,?)')
        ->execute([$pid, $tripId, $name, trim((string) ($_POST['diet'] ?? '')) ?: null]);

    $days = eachDay($trip['startDate'], $trip['endDate']);
    $stmt = db()->prepare('INSERT INTO Attendance(id, participantId, day) VALUES (?,?,?)');
    foreach ($days as $d) {
        $stmt->execute([cuid(), $pid, $d]);
    }
    redirect('/t/' . $slug . '/participants');
}

function actionRemoveParticipant(string $slug): never {
    requireOwnerBySlug($slug);
    checkCsrf();
    $id = (string) ($_POST['id'] ?? '');
    db()->prepare('DELETE FROM Participant WHERE id = ?')->execute([$id]);
    redirect('/t/' . $slug . '/participants');
}

function actionUpdateDiet(string $slug): never {
    checkCsrf();
    $id = (string) ($_POST['id'] ?? '');
    $diet = trim((string) ($_POST['diet'] ?? ''));
    db()->prepare('UPDATE Participant SET diet = ? WHERE id = ?')
        ->execute([$diet === '' ? null : $diet, $id]);
    if (isAjax()) { jsonOk(); }
    redirect('/t/' . $slug . '/participants');
}

function actionToggleAttendance(string $slug): never {
    checkCsrf();
    $pid = (string) ($_POST['participantId'] ?? '');
    $day = (string) ($_POST['day'] ?? '');
    $present = ($_POST['present'] ?? '0') === '1';
    if ($present) {
        $stmt = db()->prepare('INSERT OR IGNORE INTO Attendance(id, participantId, day) VALUES (?,?,?)');
        $stmt->execute([cuid(), $pid, $day]);
    } else {
        db()->prepare('DELETE FROM Attendance WHERE participantId = ? AND day = ?')
            ->execute([$pid, $day]);
    }
    if (isAjax()) { jsonOk(); }
    redirect('/t/' . $slug . '/participants');
}

function actionAddMeal(string $slug): never {
    checkCsrf();
    $tripId = tripIdFromSlug($slug);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') redirect('/t/' . $slug . '/repas');
    $cookId = trim((string) ($_POST['cookId'] ?? '')) ?: null;
    db()->prepare('INSERT INTO Meal(id, tripId, day, type, name, notes, cookId) VALUES (?,?,?,?,?,?,?)')
        ->execute([
            cuid(), $tripId,
            (string) ($_POST['day'] ?? ''),
            (string) ($_POST['type'] ?? 'LUNCH'),
            $name,
            trim((string) ($_POST['notes'] ?? '')) ?: null,
            $cookId,
        ]);
    redirect('/t/' . $slug . '/repas');
}

function actionRemoveMeal(string $slug): never {
    checkCsrf();
    db()->prepare('DELETE FROM Meal WHERE id = ?')
        ->execute([(string) ($_POST['id'] ?? '')]);
    redirect('/t/' . $slug . '/repas');
}

function actionUpdateMealCook(string $slug): never {
    checkCsrf();
    $id = (string) ($_POST['mealId'] ?? '');
    $cookId = trim((string) ($_POST['cookId'] ?? '')) ?: null;
    db()->prepare('UPDATE Meal SET cookId = ? WHERE id = ?')->execute([$cookId, $id]);
    if (isAjax()) { jsonOk(); }
    redirect('/t/' . $slug . '/repas');
}

function actionAddMealItem(string $slug): never {
    checkCsrf();
    $mealId = (string) ($_POST['mealId'] ?? '');
    $ingr = trim((string) ($_POST['ingredient'] ?? ''));
    if ($ingr === '') redirect('/t/' . $slug . '/repas');
    db()->prepare('INSERT INTO MealItem(id, mealId, ingredient, qtyPerPerson, unit, aisle) VALUES (?,?,?,?,?,?)')
        ->execute([
            cuid(), $mealId, $ingr,
            (float) ($_POST['qtyPerPerson'] ?? 0),
            (string) ($_POST['unit'] ?? 'g'),
            (string) ($_POST['aisle'] ?? 'Autre'),
        ]);
    redirect('/t/' . $slug . '/repas');
}

function actionRemoveMealItem(string $slug): never {
    checkCsrf();
    db()->prepare('DELETE FROM MealItem WHERE id = ?')
        ->execute([(string) ($_POST['id'] ?? '')]);
    redirect('/t/' . $slug . '/repas');
}

function actionAddCategory(string $slug): never {
    $trip = requireOwnerBySlug($slug);
    checkCsrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') redirect('/t/' . $slug . '/categories');
    db()->prepare('INSERT INTO Category(id, tripId, name, icon) VALUES (?,?,?,?)')
        ->execute([cuid(), $trip['id'], $name, trim((string) ($_POST['icon'] ?? '')) ?: null]);
    redirect('/t/' . $slug . '/categories');
}

function actionRemoveCategory(string $slug): never {
    requireOwnerBySlug($slug);
    checkCsrf();
    db()->prepare('DELETE FROM Category WHERE id = ?')
        ->execute([(string) ($_POST['id'] ?? '')]);
    redirect('/t/' . $slug . '/categories');
}

function actionAddCategoryItem(string $slug): never {
    checkCsrf();
    $catId = (string) ($_POST['categoryId'] ?? '');
    $ingr = trim((string) ($_POST['ingredient'] ?? ''));
    if ($ingr === '') redirect('/t/' . $slug . '/categories');
    $mode = (string) ($_POST['mode'] ?? 'perPerson');
    $qty = (float) ($_POST['qty'] ?? 0);
    db()->prepare('INSERT INTO CategoryItem(id, categoryId, ingredient, qtyPerPerson, qtyTotal, unit, aisle) VALUES (?,?,?,?,?,?,?)')
        ->execute([
            cuid(), $catId, $ingr,
            $mode === 'perPerson' ? $qty : null,
            $mode === 'perPerson' ? null : $qty,
            (string) ($_POST['unit'] ?? 'pièce'),
            (string) ($_POST['aisle'] ?? 'Autre'),
        ]);
    redirect('/t/' . $slug . '/categories');
}

function actionRemoveCategoryItem(string $slug): never {
    checkCsrf();
    db()->prepare('DELETE FROM CategoryItem WHERE id = ?')
        ->execute([(string) ($_POST['id'] ?? '')]);
    redirect('/t/' . $slug . '/categories');
}

function actionTogglePurchased(string $slug): never {
    checkCsrf();
    $tripId = tripIdFromSlug($slug);
    $key = trim((string) ($_POST['itemKey'] ?? ''));
    $purchased = ($_POST['purchased'] ?? '0') === '1';
    if ($key === '') { http_response_code(400); exit('missing key'); }
    if ($purchased) {
        db()->prepare('INSERT OR IGNORE INTO Purchased(tripId, itemKey) VALUES (?, ?)')
            ->execute([$tripId, $key]);
    } else {
        db()->prepare('DELETE FROM Purchased WHERE tripId = ? AND itemKey = ?')
            ->execute([$tripId, $key]);
    }
    if (isAjax()) { jsonOk(); }
    redirect('/t/' . $slug . '/courses');
}

function isAjax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function jsonOk(): never {
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}
