<?php
require_once __DIR__ . '/_layout.php';
$claimable = isClaimable($trip);
$err = isset($_GET['err']);
layoutStart('Espace organisateur', $trip);
?>
<main class="mx-auto max-w-md px-4 py-12">
  <a href="<?= h(url('/t/' . $trip['slug'])) ?>" class="text-xs text-sea-600 hover:underline">← <?= h($trip['name']) ?></a>
  <h1 class="text-2xl font-bold text-sea-800 mt-2 mb-1">Espace organisateur</h1>
  <p class="text-sm text-sea-700 mb-6">
    L'organisateur peut modifier les dates, gérer les participants et supprimer
    la sortie. L'équipage, lui, n'a pas besoin de passer par ici.
  </p>

  <?php if ($err): ?>
    <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-700">
      Code incorrect. Réessaie.
    </div>
  <?php endif; ?>

  <?php if (!$claimable): ?>
    <section class="card">
      <h2 class="text-lg font-semibold text-sea-800 mb-3">Entrer le code organisateur</h2>
      <form method="post" action="<?= h(url('/')) ?>" class="space-y-3">
        <?php csrfInput(); ?>
        <input type="hidden" name="_action" value="admin_login">
        <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
        <div>
          <label class="label" for="pin">Code PIN</label>
          <input id="pin" name="pin" inputmode="numeric" autocomplete="off" required
                 class="input w-full" placeholder="••••">
        </div>
        <button type="submit" class="btn btn-primary w-full justify-center">Devenir organisateur</button>
      </form>
      <p class="text-xs text-sea-500 mt-3">
        Tu as le lien admin secret ? Ouvre-le directement, il te connectera sans code.
      </p>
    </section>
  <?php else: ?>
    <section class="card">
      <h2 class="text-lg font-semibold text-sea-800 mb-3">Devenir l'organisateur</h2>
      <p class="text-sm text-sea-700 mb-3">
        Cette sortie n'a pas encore de code organisateur. Si tu es la personne qui
        l'a créée (ou qui la gère), réclame le rôle d'organisateur — pense ensuite
        à définir un code PIN pour empêcher quelqu'un d'autre de le faire.
      </p>
      <form method="post" action="<?= h(url('/')) ?>">
        <?php csrfInput(); ?>
        <input type="hidden" name="_action" value="admin_claim">
        <input type="hidden" name="_slug" value="<?= h($trip['slug']) ?>">
        <button type="submit" class="btn btn-primary w-full justify-center">Je suis l'organisateur</button>
      </form>
    </section>
  <?php endif; ?>
</main>
<?php layoutEnd(); ?>
