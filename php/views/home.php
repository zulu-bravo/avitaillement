<?php
require_once __DIR__ . '/_layout.php';
$today = (new DateTimeImmutable('today', new DateTimeZone('UTC')))->format('Y-m-d');
$trips = recentTrips(5);
layoutStart('Accueil');
?>
<main class="mx-auto max-w-2xl px-4 py-12">
  <header class="mb-8">
    <h1 class="text-4xl font-bold text-sea-800">⛵ Avitaillement</h1>
    <p class="mt-2 text-sea-700">
      Préparez les provisions de votre prochaine sortie en voilier : participants,
      repas et liste de courses.
    </p>
  </header>

  <section class="card">
    <h2 class="text-lg font-semibold text-sea-800 mb-4">Nouvelle sortie</h2>
    <form method="post" action="<?= h(url('/')) ?>" class="space-y-3">
      <?php csrfInput(); ?>
      <input type="hidden" name="_action" value="create_trip">
      <div>
        <label class="label" for="name">Nom de la sortie</label>
        <input id="name" name="name" required placeholder="Ex. Croisière Bretagne" class="input w-full">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label" for="startDate">Début</label>
          <input id="startDate" name="startDate" type="date" value="<?= h($today) ?>" required class="input w-full">
        </div>
        <div>
          <label class="label" for="endDate">Fin</label>
          <input id="endDate" name="endDate" type="date" value="<?= h($today) ?>" required class="input w-full">
        </div>
      </div>
      <div>
        <label class="label" for="pin">Code organisateur (optionnel, 4 chiffres min.)</label>
        <input id="pin" name="pin" inputmode="numeric" autocomplete="off" placeholder="Ex. 1234" class="input w-full">
        <p class="text-xs text-sea-500 mt-1">
          Te permet de récupérer la gestion de la sortie depuis un autre appareil.
          Tu pourras le définir plus tard.
        </p>
      </div>
      <button type="submit" class="btn btn-primary w-full justify-center">Créer la sortie</button>
    </form>
  </section>

  <?php if ($trips): ?>
    <section class="mt-8">
      <h2 class="text-lg font-semibold text-sea-800 mb-3">Sorties récentes</h2>
      <ul class="space-y-2">
        <?php foreach ($trips as $t): ?>
          <li>
            <a href="<?= h(url('/t/' . $t['slug'])) ?>" class="block card hover:border-sea-300">
              <div class="font-medium text-sea-800"><?= h($t['name']) ?></div>
              <div class="text-xs text-sea-600"><?= h($t['startDate']) ?> → <?= h($t['endDate']) ?></div>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</main>
<?php layoutEnd(); ?>
