<?php

declare(strict_types=1);
// Signale les pages du site aux moteurs compatibles IndexNow (Bing, Yandex...).
// Google n'utilise pas IndexNow : pour lui, je passe par la Search Console.
//
//   php bin/indexnow.php --essai   affiche les adresses sans rien envoyer
//   php bin/indexnow.php           envoie toutes les adresses du sitemap
//

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../config/config.php';

$arreter = static function (string $message): never {
    fwrite(STDERR, $message . "\n");
    exit(1);
};

$site = URL_SITE;
$cle = INDEXNOW_CLE;
$hote = (string) parse_url($site, PHP_URL_HOST);

if (!str_starts_with($site, 'https://')) {
    $arreter('URL_SITE doit etre une adresse https:// dans config/config.php.');
}
if (preg_match('/^[A-Za-z0-9-]{8,128}$/', $cle) !== 1) {
    $arreter('INDEXNOW_CLE est absente ou invalide dans config/config.php.');
}

$requete = static function (string $url, ?string $json = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $json === null, CURLOPT_TIMEOUT => 30]);
    if ($json !== null) {
        curl_setopt_array($ch, [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        ]);
    }
    $corps = curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), is_string($corps) ? $corps : '', curl_error($ch)];
};

[$code, $corps, $erreur] = $requete($site . '/sitemap.xml');
$xml = $code === 200 ? @simplexml_load_string($corps) : false;
if ($xml === false) {
    $arreter("Sitemap illisible ($code) $erreur");
}

$urls = [];
foreach ($xml->url as $entree) {
    $urls[] = (string) $entree->loc;
}
echo count($urls), " adresses trouvees dans le sitemap.\n";

if (in_array('--essai', $argv, true)) {
    echo implode("\n", $urls), "\n";
    exit(0);
}

// Un envoi avant la mise en ligne de la cle serait refuse, et le refus garde en memoire par Bing
$adresseCle = "$site/$cle.txt";
[$code, $corps] = $requete($adresseCle);
if ($code !== 200 || trim($corps) !== $cle) {
    $arreter("La cle n'est pas encore en ligne ($code) : $adresseCle\nRien n'a ete envoye.");
}

$donnees = (string) json_encode([
    'host'        => $hote,
    'key'         => $cle,
    'keyLocation' => $adresseCle,
    'urlList'     => array_slice($urls, 0, 10000),
], JSON_UNESCAPED_SLASHES);

// Chaque moteur verifie la cle de son cote : un refus de l'un n'empeche pas l'autre
$refus = false;
foreach (['Bing' => 'https://www.bing.com/indexnow', 'Yandex' => 'https://yandex.com/indexnow'] as $moteur => $adresse) {
    [$code, $corps, $erreur] = $requete($adresse, $donnees);
    $ok = $code === 200 || $code === 202;
    $refus = $refus || !$ok;
    echo $moteur, $ok ? " : adresses transmises ($code).\n" : " : refus ($code) $erreur $corps\n";
}
exit($refus ? 1 : 0);
