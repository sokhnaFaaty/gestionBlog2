<?php
function dd($test)
{
    echo "<pre>";
    var_dump($test);
    echo "</pre>";
    die("Yallah pitié");
}

function loadView(string $view, array $datas = [], string $layout = "base") {
    ob_start();
    extract($datas);
    require_once(ROOT ."/views/". $view.".php");
    $content = ob_get_clean();
    require_once ROOT . "/views/layouts/$layout.layout.php";
}

// Équivalent de loadView() mais pour les contrôleurs JS :
//  on renvoie du JSON au lieu d'une vue, puis on arrête le script.
 
function loadJson(array $datas, int $code = 200): void {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($datas, JSON_UNESCAPED_UNICODE);
    exit();
}


// 
//  Équivalent JSON de auth() : un fetch ne peut pas suivre une redirection
//  vers la page de login, on répond donc 401 et le JS décide quoi faire.
// 
function authJson(): void {
    if (!isConnected()) {
        loadJson(["success" => false, "message" => "Non authentifié"], 401);
    }
}

// Équivalent JSON de hasRole() : accepte plusieurs rôles, sinon 403.
function hasRoleJson(string ...$roles): void {
    foreach ($roles as $role) {
        if (hasRole($role)) return;
    }
    loadJson(["success" => false, "message" => "Accès refusé"], 403);
}

// Refuse une action de modification appelée en GET.
function requirePost(): void {
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
        loadJson(["success" => false, "message" => "Méthode non autorisée"], 405);
    }
}

// 
//  Données envoyées par le JS, que ce soit du FormData
//  (fetch avec un objet FormData) ou du JSON (Content-Type: application/json).
//  
function jsonInput(): array {
    if (!empty($_POST)) {
        return $_POST;
    }
    $body = json_decode(file_get_contents("php://input") ?: "", true);
    return is_array($body) ? nettoyerEntrees($body) : [];
}

function path(string $controller, string $action, array $params = []): string {
    // L'accueil n'a qu'une seule adresse : la racine du site.
    $url = $controller === "article" && $action === "home" ? WEBROOT : WEBROOT . "$controller/$action";
    if ($params) {
        $url .= '?' . http_build_query($params);
    }
    return $url;
}

// "L'art d'écrire à Dakar" → "l-art-d-ecrire-a-dakar"
function slug(string $texte): string {
    $texte = strtr(mb_strtolower($texte, 'UTF-8'), [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae',
    ]);
    $texte = trim(preg_replace('/[^a-z0-9]+/', '-', $texte), '-');
    return rtrim(substr($texte, 0, 80), '-');
}

// Chemin public d'un article, sans le nom de domaine : article/12-mon-titre
function cheminArticle(array $article): string {
    return "article/" . rtrim((int)$article["id_article"] . "-" . slug($article["titre"]), "-");
}

// Début d'un texte, coupé entre deux mots.
function extrait(string $texte, int $longueur): string {
    $texte = trim(preg_replace('/\s+/u', ' ', $texte));
    if (mb_strlen($texte) <= $longueur) {
        return $texte;
    }
    $debut  = mb_substr($texte, 0, $longueur);
    $espace = mb_strrpos($debut, ' ');
    return rtrim($espace ? mb_substr($debut, 0, $espace) : $debut, " ,;:.") . '…';
}

function redirectTo(string $controller, string $action, array $params = []): never {
    header('Location: ' . path($controller, $action, $params));
    exit();
}

function redirigerDefinitivement(string $url): never {
    header('Location: ' . $url, true, 301);
    exit();
}

// ── Message affiché une seule fois, sur la page suivante ──

function flash(string $message, bool $succes = true): void {
    $_SESSION["flash"] = ["message" => $message, "succes" => $succes];
}

function afficherFlash(): void {
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    if (!$flash) return;
    $couleur = $flash["succes"] ? "bg-green-50 border-green-200 text-green-800" : "bg-red-50 border-red-200 text-red-800";
    echo '<p role="status" class="max-w-3xl mx-auto mb-6 px-4 py-3 rounded-lg border text-sm ' . $couleur . '">'
        . htmlspecialchars($flash["message"]) . '</p>';
}

function countTable(string $table): int {
    
    //On nettoie le nom de la table pour empêcher l'injection SQL
    // PostgreSQL est sensible à la casse, on entoure le nom de la table de guillemets doubles si nécessaire
    $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    
    $sql = "SELECT COUNT(*) as total FROM \"$cleanTable\"";
    
    $pdo = openConnexion();
    $stmt = $pdo->query($sql);
    $result = $stmt->fetch();
    
    return (int)$result["total"];
}

function isConnected() {
    return isset($_SESSION["user"]);
}

// Relit le compte à chaque page : un changement en base compte tout de suite.
function synchroniserSession(): void {
    if (!isConnected()) return;
    require_once ROOT . "/models/authModel.php";

    $compte = findCompteById((int)($_SESSION["user"]["id_utilisateur"] ?? 0));
    if (!$compte || !empty($compte["banni"])
        || ($_SESSION["user"]["empreinte"] ?? "") !== empreinteCompte($compte)) {
        unset($_SESSION["user"], $_SESSION["csrf_token"]);
        session_regenerate_id(true);
        return;
    }
    $_SESSION["user"] = compteEnSession($compte);
}

function auth() {
    if (!isConnected()) {
        redirectTo("auth", "login");
    }
}

// Lien vers l'espace de gestion, ou null pour un visiteur ou un lecteur.
function espacePrive(): ?array {
    if (hasRole("admin"))  return [path("utilisateur", "dashboard"), "Tableau de bord"];
    if (hasRole("auteur")) return [path("article", "liste"), "Mes articles"];
    return null;
}

function hasRole(string $role) {
    if (!isConnected() || !isset($_SESSION["user"]["role"])) {
        return false;
    }
    return $_SESSION["user"]["role"] == $role;
}

// ── CSRF ──

function csrfToken(): string {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function verifierCsrf(string $token): bool {
    return !empty($_SESSION["csrf_token"])
        && is_string($_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

// ── Bascule d'affichage Tableau / Cartes (dashboards) ──

/**
 * Affiche les boutons de bascule Tableau / Cartes.
 * La liste doit contenir deux panneaux :
 *   <div data-view-container="KEY">
 *     <div data-view-pane="table">…</div>
 *     <div data-view-pane="card" class="hidden">…</div>
 *   </div>
 */
function viewToggle(string $key, string $defaut = "table"): void {
    ?>
    <div class="inline-flex rounded-lg border border-gray-300 overflow-hidden"
         data-view-toggle="<?= htmlspecialchars($key) ?>"
         data-view-defaut="<?= htmlspecialchars($defaut) ?>">
        <button type="button" data-mode="table"
                class="px-3 py-1.5 text-xs font-medium flex items-center gap-1.5 transition">
            <i class="fa-solid fa-table-list"></i> Tableau
        </button>
        <button type="button" data-mode="card"
                class="px-3 py-1.5 text-xs font-medium flex items-center gap-1.5 transition">
            <i class="fa-solid fa-grip"></i> Cartes
        </button>
    </div>
    <?php
}

// ── Image de couverture ──

/**
 * Enregistre l'image envoyée par le formulaire.
 * Renvoie le nom du fichier, ou null (avec un message dans $erreur si l'envoi a échoué).
 */
function enregistrerImage(?string &$erreur): ?string {
    $erreur = null;
    $envoi  = $_FILES["image"] ?? null;
    if (!is_array($envoi) || is_array($envoi["error"]) || $envoi["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($envoi["error"], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $envoi["size"] > 2 * 1024 * 1024) {
        $erreur = "Image trop lourde (2 Mo maximum).";
        return null;
    }
    if ($envoi["error"] !== UPLOAD_ERR_OK) {
        $erreur = "L'image n'a pas pu être envoyée. Réessayez.";
        return null;
    }

    // L'extension vient du vrai contenu du fichier, pas du nom choisi par l'utilisateur.
    $formats = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp", "image/gif" => "gif"];
    $type    = (new finfo(FILEINFO_MIME_TYPE))->file($envoi["tmp_name"]);
    if (!isset($formats[$type]) || !@getimagesize($envoi["tmp_name"])) {
        $erreur = "Format invalide (JPG, PNG, WEBP ou GIF uniquement).";
        return null;
    }

    $dossier = ROOT . "public/uploads/";
    if (!is_dir($dossier)) mkdir($dossier, 0755, true);
    $nom = time() . "_" . bin2hex(random_bytes(8)) . "." . $formats[$type];
    if (!move_uploaded_file($envoi["tmp_name"], $dossier . $nom)) {
        $erreur = "L'image n'a pas pu être enregistrée. Réessayez.";
        return null;
    }
    return $nom;
}

// ── Page 404 ──

function notFound(string $message = "Page introuvable"): never {
    if (attendDuJson()) {
        loadJson(["success" => false, "message" => $message], 404);
    }
    http_response_code(404);
    loadView("pages/404", ["message_404" => $message], "base");
    exit();
}