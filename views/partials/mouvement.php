<?php $versionMv = fn(string $f) => WEBROOT . "assets/$f?v=" . filemtime(ROOT . "public/assets/$f"); ?>
  <style>@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }</style>
  <script>
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('mv');
  </script>
  <link rel="stylesheet" href="<?= $versionMv('css/mouvement.css') ?>">
  <script src="<?= $versionMv('js/mouvement.js') ?>" defer onerror="document.documentElement.classList.remove('mv')"></script>
