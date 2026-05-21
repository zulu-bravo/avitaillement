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

$owner = isOwner($trip);
$crewUrl = rtrim(url('/t/' . $trip['slug']), '/');
$adminUrl = rtrim(url('/t/' . $trip['slug'] . '/admin/' . $trip['ownerToken']), '/');
$justCreated = isset($_GET['created']) || isset($_GET['claimed']);

layoutStart($trip['name'], $trip);
tripHeader($trip, '');
?>
<div class="space-y-6">
  <?php if ($owner && $justCreated): ?>
    <section class="card border-sea-300 bg-sea-50">
      <h2 class="text-lg font-semibold text-sea-800 mb-1">✅ Sortie prête !</h2>
      <p class="text-sm text-sea-700 mb-3">
        Tu es l'<strong>organisateur</strong> de cette sortie sur cet appareil.
        Partage le <strong>lien équipage</strong> avec ton équipage, et garde le
        <strong>lien admin</strong> pour toi (il donne tous les droits).
        <?php if (empty($trip['ownerPinHash'])): ?>
          Pense à définir un <strong>code PIN</strong> ci-dessous pour pouvoir
          récupérer ton rôle d'organisateur depuis un autre téléphone.
        <?php endif; ?>
      </p>
      <div class="space-y-2">
        <div>
          <span class="label">Lien équipage (à partager)</span>
          <div class="flex gap-2">
            <input class="input w-full text-xs" readonly value="<?= h($crewUrl) ?>" data-copy-src>
            <button type="button" class="btn btn-ghost text-xs" data-copy="<?= h($crewUrl) ?>">Copier</button>
          </div>
        </div>
        <div>
          <span class="label">Lien admin (à garder secret)</span>
          <div class="flex gap-2">
            <input class="input w-full text-xs" readonly value="<?= h($adminUrl) ?>" data-copy-src>
            <button type="button" class="btn btn-ghost text-xs" data-copy="<?= h($adminUrl) ?>">Copier</button>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($owner): ?>
    <details class="card" <?= $justCreated ? 'open' : '' ?>>
      <summary class="text-lg font-semibold text-sea-800 cursor-pointer select-none">⚙️ Espace organisateur</summary>
      <div class="mt-4 space-y-5">
        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <span class="label">Lien équipage (à partager)</span>
            <div class="flex gap-2">
              <input class="input w-full text-xs" readonly value="<?= h($crewUrl) ?>">
              <button type="button" class="btn btn-ghost text-xs" data-copy="<?= h($crewUrl) ?>">Copier</button>
            </div>
          </div>
          <div>
            <span class="label">Lien admin (secret)</span>
            <div class="flex gap-2">
              <input class="input w-full text-xs" readonly value="<?= h($adminUrl) ?>">
              <button type="button" class="btn btn-ghost text-xs" data-copy="<?= h($adminUrl) ?>">Copier</button>
            </div>
          </div>
        </div>

        <form method="post" action="<?= h(url('/')) ?>" class="border-t border-sea-100 pt-4">
          <?php csrfInput(); ?>
          <input type="hidden" name="_action" value="admin_set_pin">
          <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
          <span class="label">Code PIN de secours <?= empty($trip['ownerPinHash']) ? '(non défini)' : '(défini ✓)' ?></span>
          <div class="flex gap-2 items-center">
            <input name="pin" inputmode="numeric" autocomplete="off" placeholder="4 chiffres min. — vide pour retirer"
                   class="input w-full max-w-xs text-sm">
            <button type="submit" class="btn btn-primary text-sm">Enregistrer le PIN</button>
          </div>
          <p class="text-xs text-sea-500 mt-1">Permet de récupérer l'accès organisateur sur un autre appareil.</p>
        </form>

        <form method="post" action="<?= h(url('/')) ?>" class="border-t border-sea-100 pt-4">
          <?php csrfInput(); ?>
          <input type="hidden" name="_action" value="edit_trip">
          <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
          <span class="label">Modifier la sortie</span>
          <div class="flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[12rem]">
              <input name="name" value="<?= h($trip['name']) ?>" class="input w-full text-sm" placeholder="Nom">
            </div>
            <div>
              <label class="text-xs text-sea-600">Début</label>
              <input name="startDate" type="date" value="<?= h($trip['startDate']) ?>" class="input text-sm block">
            </div>
            <div>
              <label class="text-xs text-sea-600">Fin</label>
              <input name="endDate" type="date" value="<?= h($trip['endDate']) ?>" class="input text-sm block">
            </div>
            <button type="submit" class="btn btn-primary text-sm">Enregistrer</button>
          </div>
        </form>

        <div class="border-t border-sea-100 pt-4 flex flex-wrap gap-2 justify-between">
          <form method="post" action="<?= h(url('/')) ?>">
            <?php csrfInput(); ?>
            <input type="hidden" name="_action" value="admin_logout">
            <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
            <button type="submit" class="btn btn-ghost text-xs">Se déconnecter (cet appareil)</button>
          </form>
          <form method="post" action="<?= h(url('/')) ?>" onsubmit="return confirm('Supprimer définitivement cette sortie et toutes ses données ?')">
            <?php csrfInput(); ?>
            <input type="hidden" name="_action" value="delete_trip">
            <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
            <button type="submit" class="btn btn-danger text-xs">Supprimer la sortie</button>
          </form>
        </div>
      </div>
    </details>
  <?php endif; ?>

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
