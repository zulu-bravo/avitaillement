<?php
function layoutStart(string $title, ?array $trip = null): void {
    ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Avitaillement</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: { sea: {
  50:'#eff8fb',100:'#d6ecf3',200:'#aedae8',300:'#7ec0d6',400:'#4ea1bf',
  500:'#3585a6',600:'#2a6c8a',700:'#235770',800:'#1f475c',900:'#1c3c4e' } } } } };
</script>
<style>
  :root { --background:#f5fafd; --foreground:#0f2a3a; }
  body { background: var(--background); color: var(--foreground); }
  .btn { display:inline-flex; align-items:center; gap:.25rem; border-radius:.375rem; padding:.375rem .75rem; font-size:.875rem; font-weight:500; transition:all .15s; }
  .btn-primary { background:#2a6c8a; color:#fff; }
  .btn-primary:hover { background:#235770; }
  .btn-ghost { color:#235770; }
  .btn-ghost:hover { background:#d6ecf3; }
  .btn-danger { color:#b91c1c; }
  .btn-danger:hover { background:#fef2f2; }
  .input { border:1px solid #aedae8; background:#fff; padding:.375rem .625rem; border-radius:.375rem; font-size:.875rem; }
  .input:focus { outline:none; border-color:#3585a6; box-shadow:0 0 0 1px #3585a6; }
  .card { border:1px solid #d6ecf3; background:#fff; padding:1rem; border-radius:.5rem; box-shadow:0 1px 2px rgba(0,0,0,.05); }
  .label { display:block; font-size:.75rem; font-weight:500; color:#235770; margin-bottom:.25rem; }
</style>
</head>
<body class="min-h-screen font-sans">
<?php
}

function layoutEnd(): void {
    ?><script>
      window.AVIT = {
        csrf: <?= json_encode(csrfToken()) ?>,
        actionUrl: <?= json_encode(url('/')) ?>
      };
    </script>
    <script src="<?= h(url('/public/app.js')) ?>?v=5"></script>
</body></html><?php
}

function tripHeader(array $trip, string $current): void {
    $tabs = [
        ['' => 'Accueil'],
        ['participants' => 'Équipage'],
        ['repas' => 'Repas'],
        ['categories' => 'Catégories'],
        ['courses' => 'Liste de courses'],
    ];
    $participants = participantsForTrip($trip['id']);
    $owner = isOwner($trip);
    ?>
    <header class="border-b border-sea-200 bg-white" data-is-owner="<?= $owner ? '1' : '0' ?>">
      <div class="mx-auto max-w-6xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div>
          <a href="<?= h(url('/')) ?>" class="text-xs text-sea-600 hover:underline">⛵ Avitaillement</a>
          <h1 class="text-xl font-bold text-sea-800">
            <?= h($trip['name']) ?>
            <?php if ($owner): ?>
              <span class="align-middle ml-1 text-xs font-medium text-sea-600 bg-sea-100 rounded px-1.5 py-0.5">organisateur</span>
            <?php endif; ?>
          </h1>
          <p class="text-xs text-sea-600">
            <?= h($trip['startDate']) ?> → <?= h($trip['endDate']) ?>
          </p>
        </div>
        <div class="flex items-center gap-3" data-trip-slug="<?= h($trip['slug']) ?>">
          <span class="text-xs text-sea-700 hidden sm:inline">Je suis</span>
          <select id="me-selector" class="input min-w-[10rem]">
            <option value="">— sélectionner —</option>
            <?php foreach ($participants as $p): ?>
              <option value="<?= h($p['id']) ?>"><?= h($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" id="share-btn" class="btn btn-ghost text-xs"
                  data-share-url="<?= h(rtrim(url('/t/' . $trip['slug']), '/')) ?>">🔗 Partager</button>
          <?php if (!$owner): ?>
            <a href="<?= h(url('/t/' . $trip['slug'] . '/admin')) ?>" class="btn btn-ghost text-xs" title="Espace organisateur">⚙️ Orga</a>
          <?php endif; ?>
        </div>
      </div>
      <nav class="mx-auto max-w-6xl px-4 flex gap-1 overflow-x-auto">
        <?php foreach ($tabs as $tab): ?>
          <?php $key = array_key_first($tab); $label = $tab[$key]; $href = '/t/' . $trip['slug'] . ($key ? '/' . $key : ''); $active = ($current === $key); ?>
          <a href="<?= h(url($href)) ?>"
             class="px-3 py-2 text-sm font-medium <?= $active ? 'text-sea-900 border-b-2 border-sea-600' : 'text-sea-700 border-b-2 border-transparent hover:border-sea-400' ?> whitespace-nowrap">
            <?= h($label) ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-6">
    <?php
}

function tripFooter(): void {
    echo '</main>';
}

function csrfInput(): void {
    echo '<input type="hidden" name="_csrf" value="' . h(csrfToken()) . '">';
}
