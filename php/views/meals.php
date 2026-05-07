<?php
require_once __DIR__ . '/_layout.php';
$participants = participantsForTrip($trip['id']);
$days = eachDay($trip['startDate'], $trip['endDate']);
$meals = mealsForTrip($trip['id']);
$presence = presenceByDay($trip['id']);

$types = [
    ['LUNCH', 'Déjeuner', '☀️'],
    ['DINNER', 'Dîner', '🌙'],
];

layoutStart('Repas', $trip);
tripHeader($trip, 'repas');
?>
<div class="space-y-6">
  <p class="text-sm text-sea-700">
    Planifiez les <strong>déjeuners</strong> et <strong>dîners</strong> jour par jour.
    Les quantités sont <strong>par personne</strong> ; la liste de courses les
    multipliera automatiquement par le nombre de participants présents ce jour-là.
  </p>

  <?php foreach ($days as $day): ?>
    <section class="card">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-semibold text-sea-800 capitalize"><?= h(formatDay($day)) ?></h2>
        <span class="text-xs text-sea-600"><?= (int) ($presence[$day] ?? 0) ?> à bord</span>
      </div>
      <div class="grid md:grid-cols-2 gap-4">
        <?php foreach ($types as [$tval, $tlabel, $ticon]): ?>
          <?php $dayMeals = array_values(array_filter($meals, fn($m) => $m['day'] === $day && $m['type'] === $tval)); ?>
          <div class="rounded-lg border border-sea-100 p-3 bg-sea-50/40">
            <div class="text-sm font-semibold text-sea-700 mb-2"><?= $ticon ?> <?= h($tlabel) ?></div>
            <div class="space-y-3">
              <?php foreach ($dayMeals as $meal): ?>
                <?php
                  $ups = array_filter($meal['votes'], fn($v) => (int) $v['value'] > 0);
                  $downs = array_filter($meal['votes'], fn($v) => (int) $v['value'] < 0);
                ?>
                <div class="rounded bg-white border border-sea-100 p-3">
                  <div class="flex items-start justify-between gap-2">
                    <div class="flex-1">
                      <div class="font-medium text-sea-800"><?= h($meal['name']) ?></div>
                      <?php if ($meal['notes']): ?>
                        <div class="text-xs text-sea-600 mt-0.5"><?= h($meal['notes']) ?></div>
                      <?php endif; ?>
                      <div class="mt-1 flex items-center gap-1 text-xs">
                        <span>👨‍🍳</span>
                        <select class="input text-xs py-0.5" data-cook-select data-meal-id="<?= h($meal['id']) ?>" data-slug="<?= h($trip['slug']) ?>">
                          <option value="">— personne —</option>
                          <?php foreach ($participants as $p): ?>
                            <option value="<?= h($p['id']) ?>" <?= $p['id'] === $meal['cookId'] ? 'selected' : '' ?>><?= h($p['name']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <span data-vote-target="meal" data-target-id="<?= h($meal['id']) ?>"
                            data-up-count="<?= count($ups) ?>" data-down-count="<?= count($downs) ?>"
                            data-votes='<?= h(json_encode($meal['votes'], JSON_UNESCAPED_UNICODE)) ?>'
                            data-slug="<?= h($trip['slug']) ?>"
                            class="vote-buttons inline-flex items-center gap-1"></span>
                      <form method="post" action="<?= h(url('/')) ?>" onsubmit="return confirm('Supprimer ce repas ?')">
                        <?php csrfInput(); ?>
                        <input type="hidden" name="_action" value="remove_meal">
                        <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                        <input type="hidden" name="id" value="<?= h($meal['id']) ?>">
                        <button class="btn btn-danger text-xs">✕</button>
                      </form>
                    </div>
                  </div>

                  <?php if ($meal['items']): ?>
                    <ul class="mt-2 text-xs space-y-0.5 text-sea-700">
                      <?php foreach ($meal['items'] as $it): ?>
                        <li class="flex items-center justify-between gap-2">
                          <span>
                            <span class="font-medium"><?= h($it['ingredient']) ?></span>
                            <span class="text-sea-500">(<?= h(rtrim(rtrim(number_format((float)$it['qtyPerPerson'], 2, '.', ''), '0'), '.')) ?> <?= h($it['unit']) ?>/pers · <?= h($it['aisle']) ?>)</span>
                          </span>
                          <form method="post" action="<?= h(url('/')) ?>">
                            <?php csrfInput(); ?>
                            <input type="hidden" name="_action" value="remove_meal_item">
                            <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                            <input type="hidden" name="id" value="<?= h($it['id']) ?>">
                            <button class="text-red-500 text-xs hover:underline">×</button>
                          </form>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>

                  <form method="post" action="<?= h(url('/')) ?>" class="mt-2 grid grid-cols-2 sm:grid-cols-5 gap-1 text-xs">
                    <?php csrfInput(); ?>
                    <input type="hidden" name="_action" value="add_meal_item">
                    <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                    <input type="hidden" name="mealId" value="<?= h($meal['id']) ?>">
                    <input name="ingredient" required placeholder="Ingrédient" class="input col-span-2 text-xs py-1">
                    <input name="qtyPerPerson" type="number" step="any" required placeholder="Qté/pers" class="input text-xs py-1">
                    <select name="unit" class="input text-xs py-1">
                      <?php foreach (UNITS as $u): ?><option value="<?= h($u) ?>"><?= h($u) ?></option><?php endforeach; ?>
                    </select>
                    <select name="aisle" class="input text-xs py-1">
                      <?php foreach (AISLES as $a): ?><option value="<?= h($a) ?>"><?= h($a) ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-ghost text-xs col-span-2 sm:col-span-5 justify-center py-1 border border-dashed border-sea-200">+ Ajouter un ingrédient</button>
                  </form>
                </div>
              <?php endforeach; ?>

              <details class="rounded border border-dashed border-sea-200 p-2">
                <summary class="text-xs text-sea-700 cursor-pointer select-none">+ Ajouter un <?= mb_strtolower($tlabel) ?></summary>
                <form method="post" action="<?= h(url('/')) ?>" class="mt-2 space-y-2">
                  <?php csrfInput(); ?>
                  <input type="hidden" name="_action" value="add_meal">
                  <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                  <input type="hidden" name="day" value="<?= h($day) ?>">
                  <input type="hidden" name="type" value="<?= h($tval) ?>">
                  <input name="name" required placeholder="Ex. Pâtes carbonara" class="input w-full text-sm">
                  <select name="cookId" class="input w-full text-sm">
                    <option value="">👨‍🍳 Cuisinier (optionnel)</option>
                    <?php foreach ($participants as $p): ?>
                      <option value="<?= h($p['id']) ?>"><?= h($p['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input name="notes" placeholder="Notes (optionnel)" class="input w-full text-sm">
                  <button type="submit" class="btn btn-primary text-xs w-full justify-center">Ajouter</button>
                </form>
              </details>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>
<?php tripFooter(); layoutEnd(); ?>
