<?php
require_once __DIR__ . '/_layout.php';

$participants = participantsForTrip($trip['id']);
$presence = presenceByDay($trip['id']);
$totalParticipants = count($participants);
$meals = mealsForTrip($trip['id']);
$cats = categoriesForTrip($trip['id']);

$buckets = []; // aisle -> [key => ['ingredient','unit','qty','sources']]
$add = function (string $aisle, string $ing, string $unit, float $qty, string $src) use (&$buckets) {
    if ($qty <= 0) return;
    $key = mb_strtolower($ing) . '|' . $unit;
    if (!isset($buckets[$aisle])) $buckets[$aisle] = [];
    if (!isset($buckets[$aisle][$key])) {
        $buckets[$aisle][$key] = ['ingredient' => $ing, 'unit' => $unit, 'qty' => 0.0, 'sources' => []];
    }
    $buckets[$aisle][$key]['qty'] += $qty;
    if (!in_array($src, $buckets[$aisle][$key]['sources'], true)) {
        $buckets[$aisle][$key]['sources'][] = $src;
    }
};

foreach ($meals as $m) {
    $headcount = (int) ($presence[$m['day']] ?? 0);
    if ($headcount === 0) continue;
    foreach ($m['items'] as $it) {
        $add($it['aisle'], $it['ingredient'], $it['unit'], (float) $it['qtyPerPerson'] * $headcount, $m['name'] . ' (' . substr($m['day'], 5) . ')');
    }
}
foreach ($cats as $c) {
    foreach ($c['items'] as $it) {
        if ($it['qtyPerPerson'] !== null) {
            $add($it['aisle'], $it['ingredient'], $it['unit'], (float) $it['qtyPerPerson'] * $totalParticipants, $c['name']);
        } elseif ($it['qtyTotal'] !== null) {
            $add($it['aisle'], $it['ingredient'], $it['unit'], (float) $it['qtyTotal'], $c['name']);
        }
    }
}

$ordered = array_filter(AISLES, fn($a) => isset($buckets[$a]));
foreach (array_keys($buckets) as $a) if (!in_array($a, AISLES, true)) $ordered[] = $a;

$purchasedKeys = purchasedKeysForTrip($trip['id']);

$grandTotal = 0;
foreach ($buckets as $b) $grandTotal += count($b);

layoutStart('Liste de courses', $trip);
tripHeader($trip, 'courses');
?>
<div class="space-y-6">
  <div class="flex items-center justify-between flex-wrap gap-2">
    <p class="text-sm text-sea-700">
      Liste agrégée à partir des repas planifiés et des catégories. Quantités calculées
      en fonction des présences quotidiennes.
    </p>
    <button onclick="window.print()" class="btn btn-ghost text-xs">🖨 Imprimer</button>
  </div>

  <?php if ($grandTotal === 0): ?>
    <div class="card text-sea-700 text-sm">
      Rien à acheter pour le moment. Ajoutez des repas ou des catégories pour générer la liste.
    </div>
  <?php else: ?>
    <?php foreach ($ordered as $aisle): ?>
      <?php
        $items = array_values($buckets[$aisle]);
        usort($items, fn($a, $b) => strcoll($a['ingredient'], $b['ingredient']));
      ?>
      <section class="card break-inside-avoid">
        <h2 class="text-lg font-semibold text-sea-800 mb-2">
          <?= h($aisle) ?> <span class="text-xs font-normal text-sea-500">(<?= count($items) ?>)</span>
        </h2>
        <ul class="text-sm divide-y divide-sea-100">
          <?php foreach ($items as $it): ?>
            <?php
              $key = purchaseKey($aisle, $it['ingredient'], $it['unit']);
              $bought = isset($purchasedKeys[$key]);
            ?>
            <li class="py-1.5 flex items-baseline justify-between gap-3 purchase-row <?= $bought ? 'opacity-50 line-through' : '' ?>">
              <label class="flex items-baseline gap-2 cursor-pointer flex-1">
                <input type="checkbox"
                       class="accent-sea-500"
                       data-purchase-key="<?= h($key) ?>"
                       data-slug="<?= h($trip['slug']) ?>"
                       <?= $bought ? 'checked' : '' ?>>
                <span class="font-medium text-sea-800"><?= h($it['ingredient']) ?></span>
                <span class="text-xs text-sea-500"><?= h(implode(' + ', $it['sources'])) ?></span>
              </label>
              <span class="font-mono text-sea-700"><?= h(formatQty($it['qty'], $it['unit'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php tripFooter(); layoutEnd(); ?>
