<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function tripBySlug(string $slug): ?array {
    $stmt = db()->prepare('SELECT * FROM Trip WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function recentTrips(int $limit = 5): array {
    $stmt = db()->prepare('SELECT slug, name, startDate, endDate FROM Trip ORDER BY createdAt DESC LIMIT ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function participantsForTrip(string $tripId): array {
    $stmt = db()->prepare('SELECT * FROM Participant WHERE tripId = ? ORDER BY name COLLATE NOCASE ASC');
    $stmt->execute([$tripId]);
    $participants = $stmt->fetchAll();

    if (!$participants) return [];
    $ids = array_column($participants, 'id');
    $place = implode(',', array_fill(0, count($ids), '?'));
    $a = db()->prepare("SELECT participantId, day FROM Attendance WHERE participantId IN ($place)");
    $a->execute($ids);
    $attByPart = [];
    foreach ($a->fetchAll() as $row) {
        $attByPart[$row['participantId']][] = $row['day'];
    }
    foreach ($participants as &$p) {
        $p['attendance'] = $attByPart[$p['id']] ?? [];
    }
    return $participants;
}

function presenceByDay(string $tripId): array {
    $stmt = db()->prepare(
        'SELECT a.day, COUNT(*) AS n
         FROM Attendance a
         JOIN Participant p ON p.id = a.participantId
         WHERE p.tripId = ?
         GROUP BY a.day'
    );
    $stmt->execute([$tripId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['day']] = (int) $row['n'];
    }
    return $out;
}

function mealsForTrip(string $tripId): array {
    $stmt = db()->prepare(
        'SELECT m.*, p.name AS cookName
         FROM Meal m LEFT JOIN Participant p ON p.id = m.cookId
         WHERE m.tripId = ?
         ORDER BY m.day ASC, m.type ASC'
    );
    $stmt->execute([$tripId]);
    $meals = $stmt->fetchAll();
    if (!$meals) return [];

    $ids = array_column($meals, 'id');
    $place = implode(',', array_fill(0, count($ids), '?'));
    $items = db()->prepare("SELECT * FROM MealItem WHERE mealId IN ($place) ORDER BY ingredient ASC");
    $items->execute($ids);
    $byMeal = [];
    foreach ($items->fetchAll() as $it) $byMeal[$it['mealId']][] = $it;

    $votes = db()->prepare("SELECT * FROM Vote WHERE mealId IN ($place)");
    $votes->execute($ids);
    $vbm = [];
    foreach ($votes->fetchAll() as $v) $vbm[$v['mealId']][] = $v;

    foreach ($meals as &$m) {
        $m['items'] = $byMeal[$m['id']] ?? [];
        $m['votes'] = $vbm[$m['id']] ?? [];
    }
    return $meals;
}

function purchasedKeysForTrip(string $tripId): array {
    $stmt = db()->prepare('SELECT itemKey FROM Purchased WHERE tripId = ?');
    $stmt->execute([$tripId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) $out[$row['itemKey']] = true;
    return $out;
}

function categoriesForTrip(string $tripId): array {
    $stmt = db()->prepare('SELECT * FROM Category WHERE tripId = ? ORDER BY name COLLATE NOCASE ASC');
    $stmt->execute([$tripId]);
    $cats = $stmt->fetchAll();
    if (!$cats) return [];

    $ids = array_column($cats, 'id');
    $place = implode(',', array_fill(0, count($ids), '?'));
    $items = db()->prepare("SELECT * FROM CategoryItem WHERE categoryId IN ($place) ORDER BY ingredient ASC");
    $items->execute($ids);
    $byCat = [];
    $itemIds = [];
    foreach ($items->fetchAll() as $it) {
        $byCat[$it['categoryId']][] = $it;
        $itemIds[] = $it['id'];
    }

    $votesByItem = [];
    if ($itemIds) {
        $iplace = implode(',', array_fill(0, count($itemIds), '?'));
        $v = db()->prepare("SELECT * FROM Vote WHERE categoryItemId IN ($iplace)");
        $v->execute($itemIds);
        foreach ($v->fetchAll() as $row) {
            $votesByItem[$row['categoryItemId']][] = $row;
        }
    }
    foreach ($byCat as $cid => &$its) {
        foreach ($its as &$it) {
            $it['votes'] = $votesByItem[$it['id']] ?? [];
        }
    }
    foreach ($cats as &$c) {
        $c['items'] = $byCat[$c['id']] ?? [];
    }
    return $cats;
}
