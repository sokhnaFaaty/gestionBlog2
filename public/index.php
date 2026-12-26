<?php
error_reporting(E_ALL);
define("ROOT", dirname(__DIR__) . "/");

require_once ROOT . "config/config.php";
require_once ROOT . "config/helpers.php";
require_once ROOT . "config/validators.php";
require_once ROOT . "config/securite.php";

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || ($_SERVER['SERVER_PORT'] ?? 80) == 443;

// Derrière un proxy/CDN (ex. Cloudflare), le vrai protocole est annoncé par cette en-tête.
if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    $proto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
    if ($proto === 'https') {
        $isHttps = true;
    } elseif ($proto === 'http') {
        $isHttps = false;
    }
}

// Le nom de domaine vient du visiteur : s'il est mal formé, on prend l'adresse officielle.
$host = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $host)) {
    $host = parse_url(URL_SITE, PHP_URL_HOST);
}

// En ligne, tout passe par https : une seule adresse pour les visiteurs et pour Google.
if (!$isHttps && $host === parse_url(URL_SITE, PHP_URL_HOST) && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    redirigerDefinitivement(URL_SITE . '/' . ltrim($_SERVER['REQUEST_URI'] ?? '', '/'));
}

// Base de l'application : on dérive le sous-dossier depuis SCRIPT_NAME
// pour que l'app fonctionne aussi bien en racine de domaine qu'en sous-dossier.
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define("BASE_URL", $base);
define("WEBROOT", ($isHttps ? 'https' : 'http') . "://" . $host . $base . "/");

if (file_exists(ROOT . "env.php")) {
    require_once ROOT . "env.php";
    // Prod : on journalise les erreurs, on ne les affiche jamais au visiteur.
    ini_set('display_errors', '0');
} else {
    require_once ROOT . "env.dev.php";
    ini_set('display_errors', '1');
}
ini_set('log_errors', '1');
set_exception_handler('gererErreur');
entetesSecurite($isHttps);

$_GET     = nettoyerEntrees($_GET);
$_POST    = nettoyerEntrees($_POST);
$_REQUEST = array_merge($_GET, $_POST);

// Parse clean URLs : /controller/action → $_GET['controller'] + $_GET['action']
$_uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($base !== '' && str_starts_with($_uri, $base . '/')) {
    $_uri = substr($_uri, strlen($base));
}
$_uri = trim(rawurldecode($_uri), '/');

// Fichiers pour les moteurs de recherche : /robots.txt, /sitemap.xml, /llms.txt et la clé IndexNow.
if (in_array($_uri, ["robots.txt", "sitemap.xml", "llms.txt", INDEXNOW_CLE . ".txt"], true)) {
    $fichierSeo = $_uri;
    require ROOT . "Controllers/seoController.php";
    exit();
}

if ($_uri !== '' && empty($_GET['controller'])) {
    $_parts = explode('/', $_uri, 2);
    $_GET['controller'] = $_REQUEST['controller'] = $_parts[0];

    // /article/12-mon-titre → article/voir, id 12
    if ($_parts[0] === 'article' && preg_match('/^(\d{1,9})(-[a-z0-9-]*)?$/', $_parts[1] ?? '', $_m)) {
        $_parts[1]  = 'voir';
        $_GET['id'] = $_REQUEST['id'] = $_m[1];
    }
    if (!empty($_parts[1])) {
        $_GET['action'] = $_REQUEST['action'] = $_parts[1];
    }
}
unset($_uri, $_parts, $_m, $proto, $host, $base);

if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ── Protection CSRF : toute requête POST doit porter un jeton valide ──
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    if (!verifierCsrf($_POST["csrf_token"] ?? ($_SERVER["HTTP_X_CSRF_TOKEN"] ?? ""))) {
        pageErreur(419, "Session expirée", "Revenez en arrière, rechargez la page et réessayez. Si vous envoyiez une image, vérifiez qu'elle fait moins de 2 Mo.");
    }
}

// Un compte banni, supprimé ou dont le mot de passe a changé est déconnecté tout de suite.
synchroniserSession();

require_once(ROOT . "routes/web/router.php");
