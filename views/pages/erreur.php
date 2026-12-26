<?php /** @var string $titre @var string $message */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= htmlspecialchars($titre) ?> | Plume &amp; Clic</title>
  <link rel="icon" href="<?= WEBROOT ?>assets/images/favicon.svg" type="image/svg+xml">
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f9fafb; color: #1f2937; font: 16px/1.6 system-ui, sans-serif; }
    main { max-width: 26rem; padding: 2rem; text-align: center; }
    h1 { font-size: 1.5rem; line-height: 1.25; margin: 1rem 0 .5rem; }
    p { color: #6b7280; margin: 0 0 1.5rem; }
    a { display: inline-block; padding: .7rem 1.4rem; border-radius: .5rem; background: #1A237E; color: #fff; text-decoration: none; font-weight: 600; font-size: .9rem; }
  </style>
</head>
<body>
  <main>
    <img src="<?= WEBROOT ?>assets/images/favicon.svg" alt="" width="64" height="64">
    <h1><?= htmlspecialchars($titre) ?></h1>
    <p><?= htmlspecialchars($message) ?></p>
    <a href="<?= WEBROOT ?>">Retour à l'accueil</a>
  </main>
</body>
</html>
