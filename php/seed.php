<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/utils.php';

$pdo = db();

$pdo->prepare('DELETE FROM Trip WHERE slug = ?')->execute(['demo-bretagne']);

$tripId = cuid();
$start = '2026-06-05';
$end = '2026-06-08';
$ownerToken = bin2hex(random_bytes(16));
$pinHash = password_hash('1234', PASSWORD_DEFAULT); // PIN démo : 1234
$pdo->prepare('INSERT INTO Trip(id, slug, name, startDate, endDate, ownerToken, ownerPinHash) VALUES (?,?,?,?,?,?,?)')
    ->execute([$tripId, 'demo-bretagne', 'Croisière Bretagne (démo)', $start, $end, $ownerToken, $pinHash]);

$days = eachDay($start, $end);

$participantsData = [
    ['Alice',   'végétarienne', $days],
    ['Bruno',   null,           $days],
    ['Camille', null,           array_slice($days, 0, 2)],
    ['Damien',  'sans gluten',  array_slice($days, 1)],
];
$byName = [];
foreach ($participantsData as [$name, $diet, $att]) {
    $pid = cuid();
    $byName[$name] = $pid;
    $pdo->prepare('INSERT INTO Participant(id, tripId, name, diet) VALUES (?,?,?,?)')
        ->execute([$pid, $tripId, $name, $diet]);
    $stmt = $pdo->prepare('INSERT INTO Attendance(id, participantId, day) VALUES (?,?,?)');
    foreach ($att as $d) $stmt->execute([cuid(), $pid, $d]);
}

$cats = [
    ['Petit-déjeuner', '🥐', [
        ['Pain de mie', 4, null, 'tranche', 'Boulangerie'],
        ['Confiture', null, 2, 'pièce', 'Épicerie sucrée'],
        ['Café moulu', 20, null, 'g', 'Épicerie sucrée'],
        ['Lait', 150, null, 'ml', 'Crèmerie'],
        ['Œufs', 1, null, 'pièce', 'Crèmerie'],
    ]],
    ['Snacks & en-cas', '🍪', [
        ['Barres céréales', 2, null, 'pièce', 'Épicerie sucrée'],
        ['Pommes', 1, null, 'pièce', 'Fruits & légumes'],
    ]],
    ['Apéro', '🍷', [
        ['Chips', null, 3, 'paquet', 'Épicerie salée'],
        ['Saucisson', null, 2, 'pièce', 'Boucherie'],
        ['Vin rouge', null, 4, 'bouteille', 'Boissons'],
    ]],
    ['Boissons', '🥤', [
        ['Eau plate', 1.5, null, 'L', 'Boissons'],
    ]],
];
foreach ($cats as [$cname, $icon, $items]) {
    $cid = cuid();
    $pdo->prepare('INSERT INTO Category(id, tripId, name, icon) VALUES (?,?,?,?)')
        ->execute([$cid, $tripId, $cname, $icon]);
    $stmt = $pdo->prepare('INSERT INTO CategoryItem(id, categoryId, ingredient, qtyPerPerson, qtyTotal, unit, aisle) VALUES (?,?,?,?,?,?,?)');
    foreach ($items as [$ing, $pp, $tot, $u, $a]) {
        $stmt->execute([cuid(), $cid, $ing, $pp, $tot, $u, $a]);
    }
}

$meals = [
    [$days[0], 'DINNER', 'Pâtes carbonara', null, $byName['Bruno'], [
        ['Pâtes', 100, 'g', 'Épicerie salée'],
        ['Lardons', 80, 'g', 'Boucherie'],
        ['Œufs', 1, 'pièce', 'Crèmerie'],
        ['Parmesan', 20, 'g', 'Crèmerie'],
    ]],
    [$days[1], 'LUNCH', 'Salade niçoise', null, $byName['Camille'], [
        ['Tomates', 1, 'pièce', 'Fruits & légumes'],
        ['Œufs', 1, 'pièce', 'Crèmerie'],
        ['Thon en boîte', 50, 'g', 'Épicerie salée'],
        ['Olives', 30, 'g', 'Épicerie salée'],
    ]],
    [$days[1], 'DINNER', 'Curry de légumes', 'végé', $byName['Alice'], [
        ['Riz basmati', 80, 'g', 'Épicerie salée'],
        ['Lait de coco', 100, 'ml', 'Épicerie salée'],
        ['Courgettes', 1, 'pièce', 'Fruits & légumes'],
    ]],
    [$days[2], 'DINNER', 'Poisson grillé', null, $byName['Damien'], [
        ['Filet de cabillaud', 150, 'g', 'Poissonnerie'],
        ['Pommes de terre', 200, 'g', 'Fruits & légumes'],
        ['Citron', 0.5, 'pièce', 'Fruits & légumes'],
    ]],
];
foreach ($meals as [$d, $type, $name, $notes, $cookId, $items]) {
    $mid = cuid();
    $pdo->prepare('INSERT INTO Meal(id, tripId, day, type, name, notes, cookId) VALUES (?,?,?,?,?,?,?)')
        ->execute([$mid, $tripId, $d, $type, $name, $notes, $cookId]);
    $stmt = $pdo->prepare('INSERT INTO MealItem(id, mealId, ingredient, qtyPerPerson, unit, aisle) VALUES (?,?,?,?,?,?)');
    foreach ($items as [$ing, $pp, $u, $a]) {
        $stmt->execute([cuid(), $mid, $ing, $pp, $u, $a]);
    }
}

echo "✅ Sortie de démo créée : /t/demo-bretagne\n";
echo "   PIN organisateur : 1234\n";
echo "   Lien admin : /t/demo-bretagne/admin/$ownerToken\n";
