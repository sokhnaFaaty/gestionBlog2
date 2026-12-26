<?php
require_once ROOT . "/models/articleModel.php";
require_once ROOT . "/models/categorieModel.php";

$action = $_REQUEST["action"] ?? "home";
$actionsPubliques = ["home", "index", "voir"];
if (ctype_digit(substr($action, 0, 1))) notFound(); // adresse d'article mal recopiée
if (!in_array($action, $actionsPubliques)) {
    auth();
}


// La catégorie choisie doit exister
function erreurCategorie(string $id, array $errors): array {
    if (isset($errors["categorie_id"]) || findCategorieById((int)$id)) return [];
    return ["categorie_id" => "Choisissez une catégorie de la liste."];
}

// ── LISTE 

// Liste des articles de l'auteur connecté
// La vue est vide : les données sont chargées en JS via /articlejs/liste
$liste = function () {
    if (!hasRole("auteur") && !hasRole("admin")) {
        redirectTo("article", "home");
    }
    loadView("articles/liste", [], "side");
};

// Page d'accueil publique (paginée + filtres)
$home = function () {
    require_once ROOT . "/models/utilisateurModel.php";

    // Anciennes adresses de l'accueil (/article, /article/home) → la racine, une seule fois pour Google
    $chemin = trim((string)parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH), "/");
    if (preg_match('#(^|/)article(/(home|index)?)?$#', $chemin)) {
        parse_str((string)parse_url($_SERVER["REQUEST_URI"], PHP_URL_QUERY), $parametres);
        redirigerDefinitivement(path("article", "home", array_filter($parametres, "is_string")));
    }

    $page    = numeroPage();
    $parPage = 6;

    $filtres = [
        "id_auteur"    => (int)($_GET["auteur"] ?? 0),
        "id_categorie" => (int)($_GET["categorie"] ?? 0),
        "q"            => mb_substr(trim($_GET["q"] ?? ""), 0, 100),
    ];

    $total    = countArticlesPublies($filtres);
    if ($page > 1 && $page > ceil($total / $parPage)) notFound();
    $articles = findArticlesPubliesPagines($page, $parPage, $filtres);
    $filtree  = array_filter($filtres) !== [];

    require_once ROOT . "/config/seo.php";

    loadView("articles/home", [
        "articles"   => $articles,
        "page"       => $page,
        "totalPages" => (int)ceil($total / $parPage),
        "auteurs"    => findAuteursPublies(),
        "categories" => findAllCategories(),
        "filtres"    => $filtres,
        "seo"        => seoAccueil($page, $filtree),
    ], "base");
};

// Voir un article
$voirArticle = function () {
    require_once ROOT . "/models/commentaireModel.php";
    require_once ROOT . "/models/jaimeModel.php";
    $id = (int)($_GET["id"] ?? 0);
    $article = $id ? findArticleById($id) : false;
    $publie  = (bool)$article;

    // Un article pas encore publié : son auteur et les admins peuvent le relire
    if (!$article && $id && isConnected()) {
        $brouillon = findArticleById($id, false);
        if ($brouillon && (hasRole("admin") || (int)$brouillon["id_utilisateur"] === $_SESSION["user"]["id_utilisateur"])) {
            $article = $brouillon;
        }
    }
    if (!$article) notFound("Cet article n'existe pas ou n'est plus en ligne");

    // Une seule adresse par article : /article/12-mon-titre
    $adresse = WEBROOT . cheminArticle($article);
    if (BASE_URL . "/" . cheminArticle($article) !== parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH)) {
        redirigerDefinitivement($adresse);
    }

    require_once ROOT . "/config/seo.php";

    $commentaires = findCommentairesByArticle($id);
    $likes        = contexteJaimesArticle($id, $commentaires);

    $layout = hasRole("auteur") || hasRole("admin") ? "side" : "base";
    loadView("articles/article", [
        "article"           => $article,
        "commentaires"      => $commentaires,
        "errors"            => [],
        "publie"            => $publie,
        "seo"               => $publie ? seoArticle($article) : ["titre" => $article["titre"]],
        "aimeArticle"       => $likes["aimeArticle"],
        "commentairesAimes" => $likes["commentairesAimes"],
    ], $layout);
};

// ── CRUD AUTEUR 

$add = function () {
    if (!hasRole("auteur") && !hasRole("admin")) {
        redirectTo("article", "home");
    }
    $errors     = [];
    $categories = findAllCategories();

    if (isset($_POST["btn_publier"])) {
        $rules = [
            "titre"        => "required|max:255",
            "contenu"      => "required|max:100000",
            "categorie_id" => "required",
        ];
        $errors = validations($_POST, $rules);

        $errors += erreurCategorie($_POST["categorie_id"] ?? "", $errors);

        // L'image n'est enregistrée que si le reste est bon : pas de fichier orphelin
        $imageName = null;
        if (validate($errors)) {
            $imageName = enregistrerImage($erreurImage);
            if (!$imageName) {
                $errors["image"] = $erreurImage ?? "Une photo de couverture est obligatoire.";
            }
        } else {
            $errors["image"] = "Choisissez de nouveau votre photo de couverture.";
        }

        if (validate($errors)) {
            $articleData = [
                'titre'          => trim($_POST['titre']),
                'image'          => $imageName,
                'contenu'        => $_POST['contenu'],
                'statut'         => 'En attente',
                'id_utilisateur' => $_SESSION['user']['id_utilisateur'],
            ];
            addArticle($articleData, (int)$_POST['categorie_id']);
            flash("Article envoyé. Il sera en ligne dès qu'un administrateur l'aura validé.");
            redirectTo("article", "liste");
        }
    }

    loadView("articles/add_article", [
        "errors"     => $errors,
        "categories" => $categories,
    ], "side");
};

$edit = function () {
    if (!hasRole("auteur") && !hasRole("admin")) {
        redirectTo("article", "home");
    }
    $id = (int)($_GET["id"] ?? $_POST["id_article"] ?? 0);
    if (!$id) redirectTo("article", "liste");

    $article    = findArticleById_utilisateur($id);
    $categories = findAllCategories();

    if (!$article || (int)$article["id_utilisateur"] !== $_SESSION["user"]["id_utilisateur"]) {
        redirectTo("article", "liste");
    }

    $errors = [];

    if (isset($_POST["btn_modifier"])) {
        $rules = [
            "titre"        => "required|max:255",
            "contenu"      => "required|max:100000",
            "categorie_id" => "required",
        ];
        $errors = validations($_POST, $rules);

        $errors += erreurCategorie($_POST["categorie_id"] ?? "", $errors);

        // L'image est facultative ici : sans nouvel envoi, on garde l'ancienne
        $imageName = $article["image"];
        if (validate($errors)) {
            $imageName = enregistrerImage($erreurImage) ?? $imageName;
            if ($erreurImage) {
                $errors["image"] = $erreurImage;
            }
        }

        if (validate($errors)) {
            $data = [
                "titre"      => trim($_POST["titre"]),
                "contenu"    => $_POST["contenu"],
                "image"      => $imageName,
                "id_article" => $id,
            ];
            updateArticle($data, (int)$_POST["categorie_id"]);
            flash("Article modifié. Il repassera en ligne après validation.");
            redirectTo("article", "liste");
        }
    }

    loadView("articles/edit_article", [
        "article"    => $article,
        "categories" => $categories,
        "errors"     => $errors,
    ], "side");
};

$delete = function () {
    if (!hasRole("auteur") && !hasRole("admin")) {
        redirectTo("article", "home");
    }
    $id = (int)($_POST["id_article"] ?? 0);
    if (!$id) redirectTo("article", "liste");

    $article = findArticleById_utilisateur($id);
    if ($article && (int)$article["id_utilisateur"] === $_SESSION["user"]["id_utilisateur"]) {
        deleteArticle($id);
        flash("Article supprimé.");
    }
    redirectTo("article", "liste");
};

// ── ACTIONS ADMIN 

$changerStatut = function () {
    if (!hasRole("admin")) redirectTo("article", "home");

    $id     = (int)($_POST["id_article"] ?? 0);
    $statut = $_POST["statut"] ?? "";
    $statutsValides = ["Publie", "Rejete", "En attente"];
    if (in_array($statut, $statutsValides)) {
        updateStatutArticle($id, $statut);
    }
    redirectTo("article", "listeAdmin");
};

$listeAdmin = function () {
    if (!hasRole("admin")) redirectTo("article", "home");

    $statut   = $_GET["statut"] ?? null;
    $page     = numeroPage();
    $parPage  = 6;
    $total    = countAllArticlesAdmin($statut);
    $articles = findAllArticlesAdminPagines($statut, $page, $parPage);
    loadView("articles/listeArticles", [
        "articles"      => $articles,
        "statut_filtre" => $statut,
        "page"          => $page,
        "totalPages"    => ceil($total / $parPage),
    ], "side");
};

$banir = function () {
    if (!hasRole("admin")) redirectTo("article", "home");

    $id = (int)($_POST["id_article"] ?? 0);
    updateStatutArticle($id, "Rejete");
    redirectTo("article", "listeAdmin");
};

$search = function () {
    if (!hasRole("admin")) redirectTo("article", "home");

    $q = trim($_GET['q'] ?? '');
    header('Content-Type: application/json');
    if (strlen($q) < 2) {
        echo json_encode(['articles' => [], 'auteurs' => [], 'categories' => []]);
        exit();
    }
    echo json_encode(searchGlobal($q));
    exit();
};
$signalerArticle = function () {
    $id = (int)($_POST["id_article"] ?? 0);
    if (!$id || !findArticleById($id)) redirectTo("article", "home");
    signalerArticle($id, $_SESSION["user"]["id_utilisateur"]);
    flash("Merci, l'article a été signalé à notre équipe.");
    redirectTo("article", "voir", ["id" => $id]);
};

// ── ROUTING

$actions = [
    "index"        => $home,
    "home"         => $home,
    "liste"        => $liste,
    "voir"      => $voirArticle,
    "add"          => $add,
    "edit"         => $edit,
    "delete"       => $delete,
    "changerStatut" => $changerStatut,
    "listeAdmin"   => $listeAdmin,
    "banir"        => $banir,
    "search"       => $search,
    "signalerArticle" => $signalerArticle,
];

// $action est déjà lu en haut du fichier (pour le contrôle d'accès)
if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}