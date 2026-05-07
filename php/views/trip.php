<?php
require_once __DIR__ . '/_layout.php';
$participants = participantsForTrip($trip['id']);
$days = eachDay($trip['startDate'], $trip['endDate']);
$presence = presenceByDay($trip['id']);
$meals = mealsForTrip($trip['id']);
$cats = categoriesForTrip($trip['id']);
$totalPersonDays = array_sum($presence);
$catItemCount = 0;
foreach ($cats as $c) $catItemCount += count($c['items']);

$stats = [
    ['Participants', count($participants)],
    ['Jours', count($days)],
    ['Personnes-jours', $totalPersonDays],
    ['Repas planifiés', count($meals)],
    ['Items catégories', $catItemCount],
];

layoutStart($trip['name'], $trip);
tripHeader($trip, '');
?>
<div class="space-y-6">
  <section class="grid grid-cols-2 sm:grid-cols-5 gap-3">
    <?php foreach ($stats as [$label, $value]): ?>
      <div class="card text-center">
        <div class="text-2xl font-bold text-sea-800"><?= h((string) $value) ?></div>
        <div class="text-xs text-sea-600"><?= h($label) ?></div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <h2 class="text-lg font-semibold text-sea-800 mb-3">Présence par jour</h2>
    <?php if (!$participants): ?>
      <p class="text-sm text-sea-600">
        Aucun participant. <a class="underline text-sea-700" href="<?= h(url('/t/' . $trip['slug'] . '/participants')) ?>">Ajouter l'équipage →</a>
      </p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="text-sm w-full">
          <thead>
            <tr class="text-left text-sea-700">
              <th class="py-1 pr-3">Jour</th>
              <th class="py-1 pr-3">À bord</th>
              <th class="py-1">Détails</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($days as $d): ?>
              <?php $present = array_filter($participants, fn($p) => in_array($d, $p['attendance'], true)); ?>
              <tr class="border-t border-sea-100">
                <td class="py-1 pr-3 font-medium text-sea-800"><?= h(formatDay($d)) ?></td>
                <td class="py-1 pr-3"><?= count($present) ?></td>
                <td class="py-1 text-sea-600"><?= h(implode(', ', array_column($present, 'name'))) ?: '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($meals): ?>
    <section class="card">
      <h2 class="text-lg font-semibold text-sea-800 mb-3">Qui cuisine quoi ?</h2>
      <ul class="text-sm divide-y divide-sea-100">
        <?php foreach ($meals as $m): ?>
          <li class="py-1.5 flex items-baseline justify-between gap-3">
            <span>
              <span class="text-sea-600 text-xs mr-2">
                <?= h(substr($m['day'], 5)) ?> · <?= $m['type'] === 'LUNCH' ? '☀️' : '🌙' ?>
              </span>
              <span class="font-medium text-sea-800"><?= h($m['name']) ?></span>
            </span>
            <span class="text-sm text-sea-700">
              <?php if ($m['cookName']): ?>
                👨‍🍳 <?= h($m['cookName']) ?>
              <?php else: ?>
                <span class="text-sea-400 italic">à attribuer</span>
              <?php endif; ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <section class="card">
    <h2 class="text-lg font-semibold text-sea-800 mb-2">Pour démarrer</h2>
    <ol class="text-sm text-sea-700 space-y-1 list-decimal pl-5">
      <li><a class="underline" href="<?= h(url('/t/' . $trip['slug'] . '/participants')) ?>">Ajouter l'équipage</a> et leurs jours de présence</li>
      <li><a class="underline" href="<?= h(url('/t/' . $trip['slug'] . '/repas')) ?>">Planifier les repas</a> (déjeuner / dîner)</li>
      <li><a class="underline" href="<?= h(url('/t/' . $trip['slug'] . '/categories')) ?>">Compléter les catégories</a> (petit-déj, snacks, apéro…)</li>
      <li><a class="underline" href="<?= h(url('/t/' . $trip['slug'] . '/courses')) ?>">Imprimer la liste de courses</a> agrégée</li>
    </ol>
  </section>
</div>
<?php tripFooter(); layoutEnd(); ?>
