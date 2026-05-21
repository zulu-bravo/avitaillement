<?php
require_once __DIR__ . '/_layout.php';
$participants = participantsForTrip($trip['id']);
$days = eachDay($trip['startDate'], $trip['endDate']);
$owner = isOwner($trip);
layoutStart('Équipage', $trip);
tripHeader($trip, 'participants');
?>
<div class="space-y-6" data-participants <?= $owner ? 'data-owner="1"' : 'data-owner="0"' ?>>
  <?php if ($owner): ?>
    <section class="card">
      <h2 class="text-lg font-semibold text-sea-800 mb-3">Ajouter un participant</h2>
      <form method="post" action="<?= h(url('/')) ?>" class="flex flex-wrap gap-2 items-end">
        <?php csrfInput(); ?>
        <input type="hidden" name="_action" value="add_participant">
        <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
        <div class="flex-1 min-w-[12rem]">
          <label class="label">Prénom</label>
          <input name="name" required class="input w-full" placeholder="Ex. Marin">
        </div>
        <div class="flex-1 min-w-[14rem]">
          <label class="label">Régime alimentaire (optionnel)</label>
          <input name="diet" class="input w-full" placeholder="Ex. végétarien, sans gluten…">
        </div>
        <button type="submit" class="btn btn-primary">Ajouter</button>
      </form>
    </section>
  <?php else: ?>
    <div class="rounded-md bg-sea-50 border border-sea-200 px-3 py-2 text-sm text-sea-700">
      Sélectionne ton nom dans <strong>« Je suis »</strong> en haut : tu pourras
      ajuster <strong>ta</strong> présence et ton régime. La gestion de l'équipage
      est réservée à l'organisateur.
    </div>
  <?php endif; ?>

  <section class="card">
    <h2 class="text-lg font-semibold text-sea-800 mb-3">Équipage (<?= count($participants) ?>)</h2>
    <?php if (!$participants): ?>
      <p class="text-sm text-sea-600">Aucun participant. Ajoutez votre équipage ci-dessus.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="text-sm w-full">
          <thead>
            <tr class="text-left text-sea-700 border-b border-sea-200">
              <th class="py-2 pr-3">Nom</th>
              <th class="py-2 pr-3">Régime</th>
              <?php foreach ($days as $d): ?>
                <th class="py-2 px-1 text-center font-medium"><?= h(formatDay($d)) ?></th>
              <?php endforeach; ?>
              <th class="py-2 pl-3"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($participants as $p): ?>
              <tr class="border-b border-sea-100" data-row-participant="<?= h($p['id']) ?>">
                <td class="py-2 pr-3 font-medium text-sea-800 whitespace-nowrap"><?= h($p['name']) ?></td>
                <td class="py-2 pr-3">
                  <input type="text" class="input w-full max-w-[14rem]"
                         value="<?= h($p['diet'] ?? '') ?>"
                         data-update-diet
                         data-participant-id="<?= h($p['id']) ?>"
                         data-slug="<?= h($trip['slug']) ?>"
                         placeholder="—">
                </td>
                <?php foreach ($days as $d): ?>
                  <?php $present = in_array($d, $p['attendance'], true); ?>
                  <td class="py-2 px-1 text-center">
                    <button type="button"
                            data-toggle-att
                            data-participant-id="<?= h($p['id']) ?>"
                            data-day="<?= h($d) ?>"
                            data-slug="<?= h($trip['slug']) ?>"
                            data-present="<?= $present ? '1' : '0' ?>"
                            class="att-btn w-7 h-7 rounded-full border text-sm transition <?= $present ? 'bg-sea-500 text-white border-sea-500' : 'border-sea-200 text-sea-400 hover:border-sea-400' ?>">
                      <?= $present ? '✓' : '' ?>
                    </button>
                  </td>
                <?php endforeach; ?>
                <td class="py-2 pl-3">
                  <?php if ($owner): ?>
                    <form method="post" action="<?= h(url('/')) ?>" onsubmit="return confirm('Supprimer ce participant ?')">
                      <?php csrfInput(); ?>
                      <input type="hidden" name="_action" value="remove_participant">
                      <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                      <input type="hidden" name="id" value="<?= h($p['id']) ?>">
                      <button class="btn btn-danger" title="Retirer">✕</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php tripFooter(); layoutEnd(); ?>
