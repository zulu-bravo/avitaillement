<?php
require_once __DIR__ . '/_layout.php';
layoutStart('Introuvable');
?>
<main class="mx-auto max-w-2xl px-4 py-20 text-center">
  <h1 class="text-3xl font-bold text-sea-800">404</h1>
  <p class="text-sea-700 mt-2">Cette sortie n'existe pas.</p>
  <a href="<?= h(url('/')) ?>" class="btn btn-primary mt-6">Retour à l'accueil</a>
</main>
<?php layoutEnd(); ?>
