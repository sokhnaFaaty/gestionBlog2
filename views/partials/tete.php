<?php
/** Balises communes aux trois mises en page. @var array|null $seo */
require_once ROOT . "config/seo.php";
$seo         = $seo ?? [];
$titrePage   = ($seo["titre"] ?? "") !== "" ? $seo["titre"] . " | " . NOM_SITE : NOM_SITE;
$descPage    = $seo["description"] ?? "";
$public      = isset($seo["chemin"]);
// Une copie du site (ordinateur, test) ne doit jamais concurrencer le vrai dans Google.
$officiel    = parse_url(WEBROOT, PHP_URL_HOST) === parse_url(URL_SITE, PHP_URL_HOST);
$imagePage   = adresseOfficielle($seo["image"] ?? "assets/images/partage.png");
?>
  <title><?= htmlspecialchars($titrePage) ?></title>
  <meta name="robots" content="<?= $public && $officiel ? "index, follow, max-image-preview:large" : "noindex, follow" ?>">
<?php if ($public): ?>
  <meta name="description" content="<?= htmlspecialchars($descPage) ?>">
  <link rel="canonical" href="<?= htmlspecialchars(adresseOfficielle($seo["chemin"])) ?>">
  <meta property="og:site_name" content="<?= htmlspecialchars(NOM_SITE) ?>">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:type" content="<?= isset($seo["article"]) ? "article" : "website" ?>">
  <meta property="og:title" content="<?= htmlspecialchars($seo["titre"]) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($descPage) ?>">
  <meta property="og:url" content="<?= htmlspecialchars(adresseOfficielle($seo["chemin"])) ?>">
  <meta property="og:image" content="<?= htmlspecialchars($imagePage) ?>">
<?php if (isset($seo["article"])): ?>
  <meta property="article:published_time" content="<?= htmlspecialchars($seo["article"]) ?>">
<?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <script type="application/ld+json"><?= json_encode(["@context" => "https://schema.org", "@graph" => $seo["donnees"]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
<?php if (VERIFICATION_GOOGLE !== ''): ?>
  <meta name="google-site-verification" content="<?= htmlspecialchars(VERIFICATION_GOOGLE) ?>">
<?php endif; ?>
<?php if (VERIFICATION_BING !== ''): ?>
  <meta name="msvalidate.01" content="<?= htmlspecialchars(VERIFICATION_BING) ?>">
<?php endif; ?>
  <link rel="icon" href="<?= WEBROOT ?>favicon.ico" sizes="48x48">
  <link rel="icon" href="<?= WEBROOT ?>assets/images/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= WEBROOT ?>assets/images/icone-180.png">
  <meta name="theme-color" content="#1A237E">
