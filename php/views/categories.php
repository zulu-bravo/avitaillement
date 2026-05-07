<?php
require_once __DIR__ . '/_layout.php';
$cats = categoriesForTrip($trip['id']);
$participants = participantsForTrip($trip['id']);
layoutStart('Catégories', $trip);
tripHeader($trip, 'categories');
?>
<div class="space-y-6">
  <p class="text-sm text-sea-700">
    Pour le <strong>petit-déjeuner</strong>, les <strong>snacks</strong> ou
    l'<strong>apéro</strong>, on liste les produits sans planning par jour.
    L'équipage peut voter sur ce qu'il aime ; les quantités peuvent être
    définies <em>par personne</em> ou <em>au total</em>.
  </p>

  <?php foreach ($cats as $cat): ?>
    <section class="card">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-semibold text-sea-800">
          <?= $cat['icon'] ? h($cat['icon']) . ' ' : '' ?><?= h($cat['name']) ?>
        </h2>
        <form method="post" action="<?= h(url('/')) ?>" onsubmit="return confirm('Supprimer cette catégorie ?')">
          <?php csrfInput(); ?>
          <input type="hidden" name="_action" value="remove_category">
          <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
          <input type="hidden" name="id" value="<?= h($cat['id']) ?>">
          <button class="btn btn-danger text-xs">✕ Catégorie</button>
        </form>
      </div>

      <?php if (!$cat['items']): ?>
        <p class="text-sm text-sea-600 mb-3">Aucun produit pour le moment.</p>
      <?php else: ?>
        <ul class="text-sm divide-y divide-sea-100 mb-3">
          <?php foreach ($cat['items'] as $it): ?>
            <?php
              $ups = array_filter($it['votes'], fn($v) => (int) $v['value'] > 0);
              $downs = array_filter($it['votes'], fn($v) => (int) $v['value'] < 0);
            ?>
            <li class="py-2 flex items-center justify-between gap-2">
              <div class="flex-1">
                <div class="font-medium text-sea-800"><?= h($it['ingredient']) ?></div>
                <div class="text-xs text-sea-600">
                  <?php if ($it['qtyPerPerson'] !== null): ?>
                    <?= h(rtrim(rtrim(number_format((float)$it['qtyPerPerson'], 2, '.', ''), '0'), '.')) ?> <?= h($it['unit']) ?> / personne
                  <?php else: ?>
                    <?= h(rtrim(rtrim(number_format((float)$it['qtyTotal'], 2, '.', ''), '0'), '.')) ?> <?= h($it['unit']) ?> (total)
                  <?php endif; ?>
                  · <?= h($it['aisle']) ?>
                </div>
              </div>
              <span data-vote-target="categoryItem" data-target-id="<?= h($it['id']) ?>"
                    data-up-count="<?= count($ups) ?>" data-down-count="<?= count($downs) ?>"
                    data-votes='<?= h(json_encode($it['votes'], JSON_UNESCAPED_UNICODE)) ?>'
                    data-slug="<?= h($trip['slug']) ?>"
                    class="vote-buttons inline-flex items-center gap-1"></span>
              <form method="post" action="<?= h(url('/')) ?>">
                <?php csrfInput(); ?>
                <input type="hidden" name="_action" value="remove_category_item">
                <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
                <input type="hidden" name="id" value="<?= h($it['id']) ?>">
                <button class="btn btn-danger text-xs">✕</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <details class="rounded border border-dashed border-sea-200 p-2">
        <summary class="text-xs text-sea-700 cursor-pointer select-none">+ Ajouter un produit</summary>
        <form method="post" action="<?= h(url('/')) ?>" class="mt-2 grid grid-cols-2 sm:grid-cols-6 gap-2 text-xs">
          <?php csrfInput(); ?>
          <input type="hidden" name="_action" value="add_category_item">
          <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
          <input type="hidden" name="categoryId" value="<?= h($cat['id']) ?>">
          <input name="ingredient" required placeholder="Produit" class="input col-span-2 text-xs py-1">
          <select name="mode" class="input text-xs py-1">
            <option value="perPerson">par pers.</option>
            <option value="total">total</option>
          </select>
          <input name="qty" type="number" step="any" required placeholder="Qté" class="input text-xs py-1">
          <select name="unit" class="input text-xs py-1">
            <?php foreach (UNITS as $u): ?><option value="<?= h($u) ?>"><?= h($u) ?></option><?php endforeach; ?>
          </select>
          <select name="aisle" class="input text-xs py-1">
            <?php foreach (AISLES as $a): ?><option value="<?= h($a) ?>"><?= h($a) ?></option><?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary text-xs col-span-2 sm:col-span-6 justify-center py-1">Ajouter</button>
        </form>
      </details>
    </section>
  <?php endforeach; ?>

  <section class="card">
    <h2 class="text-lg font-semibold text-sea-800 mb-3">Nouvelle catégorie</h2>
    <form method="post" action="<?= h(url('/')) ?>" class="flex flex-wrap gap-2 items-end">
      <?php csrfInput(); ?>
      <input type="hidden" name="_action" value="add_category">
      <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
      <div class="flex-1 min-w-[12rem]">
        <label class="label">Nom</label>
        <input name="name" required class="input w-full" placeholder="Ex. Goûter, Vrac…">
      </div>
      <div class="w-24">
        <label class="label">Emoji</label>
        <input name="icon" maxlength="2" class="input w-full" placeholder="🍫">
      </div>
      <button type="submit" class="btn btn-primary">Ajouter</button>
    </form>
  </section>
</div>
<?php tripFooter(); layoutEnd(); ?>
