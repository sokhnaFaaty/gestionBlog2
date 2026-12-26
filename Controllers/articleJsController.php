<?php
require_once ROOT . "/models/articleModel.php";
require_once ROOT . "/models/categorieModel.php";

/**
 * Contrôleur "API" des articles : il ne renvoie QUE du JSON.
 * Les vues sont chargées (vides) par articleController.php,
 * puis remplies par le JS qui appelle ce contrôleur.
 */

$action           = $_REQUEST["action"] ?? "home";
$actionsPubliques = ["home", "voir"];

if (!in_array($action, $actionsPubliques)) {
    authJson();
}

// La catégorie choisie doit exister
$erreurCategorie = function (array $datas, array $errors): array {
    if (isset($errors["categorie_id"]) || findCategorieById((int)$datas["categorie_id"])) return [];
    return ["categorie_id" => "Choisissez une catégorie de la liste."];
};

// ── LECTURE ──

// Accueil public : articles publiés, paginés
$home = function () {
    $page    = numeroPage();
    $parPage = 3;
    $total   = countArticlesPublies();

    loadJson([
        "success"    => true,
        "articles"   => findArticlesPubliesPagines($page, $parPage),
        "total"      => $total,
        "page"       => $page,
        "totalPages" => (int)ceil($total / $parPage),
    ]);
};

// Liste des articles de l'auteur connecté
$liste = function () {
    hasRoleJson("auteur", "admin");

    $page    = numeroPage();
    $parPage = 6;
    $total   = countAllArticles();

    loadJson([
        "success"    => true,
        "articles"   => findAllArticlesPagines($page, $parPage),
        "total"      => $total,
        "page"       => $page,
        "totalPages" => (int)ceil($total / $parPage),
    ]);
};

// Un article publié + ses commentaires
$voir = function () {
    require_once ROOT . "/models/commentaireModel.php";

    $id      = (int)($_GET["id"] ?? 0);
    $article = $id ? findArticleById($id) : false;

    if (!$article) {
        loadJson(["success" => false, "message" => "Article introuvable"], 404);
    }

    loadJson([
        "success"      => true,
        "article"      => $article,
        "commentaires" => findCommentairesByArticle($id),
    ]);
};

// Un article de l'auteur connecté (pour pré-remplir le formulaire de modification)
$edition = function () {
    hasRoleJson("auteur", "admin");

    $id      = (int)($_GET["id"] ?? 0);
    $article = $id ? findArticleById_utilisateur($id) : false;

    if (!$article) {
        loadJson(["success" => false, "message" => "Article introuvable"], 404);
    }
    if ((int)$article["id_utilisateur"] !== (int)$_SESSION["user"]["id_utilisateur"]) {
        loadJson(["success" => false, "message" => "Accès refusé"], 403);
    }

    loadJson([
        "success"    => true,
        "article"    => $article,
        "categories" => findAllCategories(),
    ]);
};

// ── ÉCRITURE (auteur) ──

$add = function () use ($erreurCategorie) {
    hasRoleJson("auteur", "admin");
    requirePost();

    $datas  = jsonInput();
    $errors = validations($datas, [
        "titre"        => "required|max:255",
        "contenu"      => "required|max:100000",
        "categorie_id" => "required",
    ]);

    $errors += $erreurCategorie($datas, $errors);

    // L'image n'est enregistrée que si le reste est bon : pas de fichier orphelin
    $image = validate($errors) ? enregistrerImage($erreurImage) : null;
    if (validate($errors) && !$image) {
        $errors["image"] = $erreurImage ?? "Une photo de couverture est obligatoire.";
    }
    if (!validate($errors)) {
        loadJson(["success" => false, "errors" => $errors], 422);
    }

    addArticle([
        "titre"          => trim($datas["titre"]),
        "image"          => $image,
        "contenu"        => $datas["contenu"],
        "statut"         => "En attente",
        "id_utilisateur" => $_SESSION["user"]["id_utilisateur"],
    ], (int)$datas["categorie_id"]);

    loadJson([
        "success"  => true,
        "message"  => "Article créé, en attente de validation.",
        "redirect" => path("article", "liste"),
    ]);
};

$edit = function () use ($erreurCategorie) {
    hasRoleJson("auteur", "admin");
    requirePost();

    $datas   = jsonInput();
    $id      = (int)($datas["id_article"] ?? 0);
    $article = $id ? findArticleById_utilisateur($id) : false;

    if (!$article) {
        loadJson(["success" => false, "message" => "Article introuvable"], 404);
    }
    if ((int)$article["id_utilisateur"] !== (int)$_SESSION["user"]["id_utilisateur"]) {
        loadJson(["success" => false, "message" => "Accès refusé"], 403);
    }

    $errors = validations($datas, [
        "titre"        => "required|max:255",
        "contenu"      => "required|max:100000",
        "categorie_id" => "required",
    ]);

    $errors += $erreurCategorie($datas, $errors);

    // L'image est facultative en modification : on garde l'ancienne si rien n'est envoyé
    $nouvelle = validate($errors) ? enregistrerImage($erreurImage) : null;
    if (!empty($erreurImage)) {
        $errors["image"] = $erreurImage;
    }
    if (!validate($errors)) {
        loadJson(["success" => false, "errors" => $errors], 422);
    }

    updateArticle([
        "titre"      => trim($datas["titre"]),
        "contenu"    => $datas["contenu"],
        "image"      => $nouvelle ?: $article["image"],
        "id_article" => $id,
    ], (int)$datas["categorie_id"]);

    loadJson([
        "success"  => true,
        "message"  => "Article modifié, en attente de validation.",
        "redirect" => path("article", "liste"),
    ]);
};

$delete = function () {
    hasRoleJson("auteur", "admin");
    requirePost();

    $id      = (int)(jsonInput()["id_article"] ?? 0);
    $article = $id ? findArticleById_utilisateur($id) : false;

    if (!$article) {
        loadJson(["success" => false, "message" => "Article introuvable"], 404);
    }
    if ((int)$article["id_utilisateur"] !== (int)$_SESSION["user"]["id_utilisateur"]) {
        loadJson(["success" => false, "message" => "Accès refusé"], 403);
    }

    deleteArticle($id);
    loadJson(["success" => true, "message" => "Article supprimé."]);
};

$signaler = function () {
    requirePost();

    $id = (int)(jsonInput()["id_article"] ?? 0);
    if (!$id || !findArticleById($id)) {
        loadJson(["success" => false, "message" => "Article introuvable"], 404);
    }

    signalerArticle($id, $_SESSION["user"]["id_utilisateur"]);
    loadJson(["success" => true, "message" => "Article signalé."]);
};

// ── ADMIN ──

$listeAdmin = function () {
    hasRoleJson("admin");

    $statut  = $_GET["statut"] ?? null;
    $page    = numeroPage();
    $parPage = 6;
    $total   = countAllArticlesAdmin($statut);

    loadJson([
        "success"       => true,
        "articles"      => findAllArticlesAdminPagines($statut, $page, $parPage),
        "statut_filtre" => $statut,
        "total"         => $total,
        "page"          => $page,
        "totalPages"    => (int)ceil($total / $parPage),
    ]);
};

$changerStatut = function () {
    hasRoleJson("admin");
    requirePost();

    $datas  = jsonInput();
    $id     = (int)($datas["id_article"] ?? 0);
    $statut = $datas["statut"] ?? "";

    if (!$id || !in_array($statut, ["Publie", "Rejete", "En attente"])) {
        loadJson(["success" => false, "message" => "Statut invalide"], 400);
    }

    updateStatutArticle($id, $statut);
    loadJson(["success" => true, "message" => "Statut mis à jour.", "statut" => $statut]);
};

$search = function () {
    hasRoleJson("admin");

    $q = trim($_GET["q"] ?? "");
    if (strlen($q) < 2) {
        loadJson([
            "success"    => true,
            "articles"   => [],
            "auteurs"    => [],
            "categories" => [],
        ]);
    }

    loadJson(["success" => true] + searchGlobal($q));
};

// ── ROUTING ──

$actions = [
    "home"          => $home,
    "liste"         => $liste,
    "voir"          => $voir,
    "edition"       => $edition,
    "add"           => $add,
    "edit"          => $edit,
    "delete"        => $delete,
    "signaler"      => $signaler,
    "listeAdmin"    => $listeAdmin,
    "changerStatut" => $changerStatut,
    "search"        => $search,
];

if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    loadJson(["success" => false, "message" => "Action introuvable"], 404);
}
