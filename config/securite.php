<?php
// ── En-têtes ──

function entetesSecurite(bool $https): void {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'");
    if ($https) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// ── Données reçues ──

// Aucun formulaire du site n'envoie de tableau : on ne garde que du texte lisible.
function nettoyerEntrees(array $entrees): array {
    $propres = [];
    foreach ($entrees as $cle => $valeur) {
        if (is_scalar($valeur)) {
            $propres[$cle] = str_replace("\0", '', mb_scrub((string)$valeur, 'UTF-8'));
        }
    }
    return $propres;
}

// Numéro de page demandé, toujours entre 1 et 100 000.
function numeroPage(): int {
    return min(max((int)($_GET["page"] ?? 1), 1), 100000);
}

// ── Limiteur (connexion, contact, newsletter...) ──
// Les compteurs sont de petits fichiers temporaires : aucune table à créer.

function _fichierEssais(string $cle): string {
    $dossier = sys_get_temp_dir() . '/plume-et-clic-' . substr(hash('sha256', ROOT), 0, 12);
    if (!is_dir($dossier)) {
        @mkdir($dossier, 0700, true);
    }
    return $dossier . '/' . hash('sha256', $cle);
}

function _lireEssais(string $cle, int $secondes): array {
    $fichier = _fichierEssais($cle);
    $essais  = is_file($fichier) ? json_decode((string)@file_get_contents($fichier), true) : [];
    $debut   = time() - $secondes;
    return array_values(array_filter(is_array($essais) ? $essais : [], fn($t) => is_int($t) && $t > $debut));
}

function limiteAtteinte(string $cle, int $maximum, int $secondes = 900): bool {
    return count(_lireEssais($cle, $secondes)) >= $maximum;
}

function compterEssai(string $cle, int $secondes = 900): void {
    $essais   = _lireEssais($cle, $secondes);
    $essais[] = time();
    @file_put_contents(_fichierEssais($cle), json_encode($essais), LOCK_EX);
}

function oublierEssais(string $cle): void {
    $fichier = _fichierEssais($cle);
    if (is_file($fichier)) {
        @unlink($fichier);
    }
}

// Pour les formulaires ouverts à tous : vrai si l'envoi est accepté.
function envoiAutorise(string $formulaire, int $maximum = 10, int $secondes = 3600): bool {
    $cle = $formulaire . '|' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (limiteAtteinte($cle, $maximum, $secondes)) {
        return false;
    }
    compterEssai($cle, $secondes);
    return true;
}

// ── Erreurs ──

// Les contrôleurs en "js" ne répondent que du JSON.
function attendDuJson(): bool {
    return str_ends_with(strtolower((string)($_REQUEST['controller'] ?? '')), 'js')
        || !empty($_SERVER['HTTP_X_CSRF_TOKEN']);
}

// Page autonome : elle s'affiche même si la base de données est en panne.
function pageErreur(int $code, string $titre, string $message): never {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (attendDuJson()) {
        loadJson(["success" => false, "message" => $message], $code);
    }
    http_response_code($code);
    require ROOT . "views/pages/erreur.php";
    exit();
}

function gererErreur(\Throwable $e): void {
    error_log((string)$e);

    $etat = $e instanceof PDOException ? (string)$e->getCode() : '';
    if (in_array($etat, ['22003', '22P02', '22021'], true)) {
        pageErreur(404, "Page introuvable", "Cette adresse n'existe pas.");
    }
    if (in_array($etat, ['22001', '23503', '23505', '23514'], true)) {
        pageErreur(409, "Enregistrement impossible", "Ces informations n'ont pas pu être enregistrées. Vérifiez-les et réessayez.");
    }
    if ($e instanceof BaseIndisponible) {
        pageErreur(503, "Le blog fait une pause", "Le service est momentanément indisponible. Réessayez dans quelques minutes.");
    }
    pageErreur(500, "Une erreur est survenue", "Le problème a été noté. Réessayez dans quelques minutes.");
}

class BaseIndisponible extends RuntimeException {}
