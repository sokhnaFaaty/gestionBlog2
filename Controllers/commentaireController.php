<?php
require_once ROOT . "/models/commentaireModel.php";
require_once ROOT . "/models/articleModel.php";

$action = $_REQUEST["action"] ?? "index";

// Actions publiques — pas de vérification
$actionsPubliques = ["index"];

if (!in_array($action, $actionsPubliques)) {
    auth();
}

// ── ACTIONS LECTEUR / AUTEUR 

$ajouter = function () {
    $id      = (int)($_POST["id_article"] ?? 0);
    $article = $id ? findArticleById($id) : false;
    if (!$article) notFound("Cet article n'existe pas ou n'est plus en ligne");

    $errors = validations($_POST, ["contenu" => "required|max:2000"]);
    if (validate($errors) && !envoiAutorise("commentaire|" . $_SESSION["user"]["id_utilisateur"], 10, 600)) {
        $errors["contenu"] = "Vous commentez très vite ! Patientez quelques minutes.";
    }

    if (validate($errors)) {
        addCommentaire($id, $_SESSION["user"]["id_utilisateur"], trim($_POST["contenu"]));
        redirectTo("article", "voir", ["id" => $id]);
    }

    $commentaires = findCommentairesByArticle($id);

    require_once ROOT . "/models/jaimeModel.php";
    $likes = contexteJaimesArticle($id, $commentaires);

    $layout = hasRole("auteur") || hasRole("admin") ? "side" : "base";
    loadView("articles/article", [
        "article"           => $article,
        "commentaires"      => $commentaires,
        "errors"            => $errors,
        "publie"            => true,
        "aimeArticle"       => $likes["aimeArticle"],
        "commentairesAimes" => $likes["commentairesAimes"],
    ], $layout);
};

$modifier = function () {
    $id_commentaire = (int)($_POST["id_commentaire"] ?? 0);
    $id_article     = (int)($_POST["id_article"] ?? 0);
    $contenu        = trim($_POST["contenu"] ?? "");

    if ($contenu !== "" && mb_strlen($contenu) <= 2000) {
        modifierCommentaire($id_commentaire, $_SESSION["user"]["id_utilisateur"], $contenu);
    }
    redirectTo("article", "voir", ["id" => $id_article]);
};

$supprimer = function () {
    $id_commentaire = (int)($_POST["id_commentaire"] ?? 0);
    $id_article     = (int)($_POST["id_article"] ?? 0);
    supprimerCommentaire($id_commentaire, $_SESSION["user"]["id_utilisateur"]);
    redirectTo("article", "voir", ["id" => $id_article]);
};

$signalerCommentaire = function () {
    $id_commentaire = (int)($_POST["id_commentaire"] ?? 0);
    $id_article     = (int)($_POST["id_article"] ?? 0);
    if (!findCommentairePublic($id_commentaire)) redirectTo("article", "home");
    signalerCommentaire($id_commentaire, $_SESSION["user"]["id_utilisateur"]);
    flash("Merci, le commentaire a été signalé à notre équipe.");
    redirectTo("article", "voir", ["id" => $id_article]);
};

// ── ACTIONS ADMIN 

$supprimerAdmin = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $id = (int)($_POST["id_commentaire"] ?? 0);
    if ($id) deleteCommentaire($id);
    redirectTo("article", "listeAdmin");
};

$signalements = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $page         = numeroPage();
    $parPage      = 6;
    $total        = countSignalementsCommentaires();
    $signalements = findSignalementsCommentairesPagines($page, $parPage);
    loadView("commentaires/signalements", [
        "signalements" => $signalements,
        "page"         => $page,
        "total"        => $total,
        "totalPages"   => ceil($total / $parPage),
    ], "side");
};

$supprimerSignale = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $id = (int)($_POST["id_commentaire"] ?? 0);
    if ($id) deleteCommentaire($id);
    redirectTo("commentaire", "signalements");
};

// ── ROUTING 

$actions = [
    "ajouter"          => $ajouter,
    "modifier"         => $modifier,
    "supprimer"        => $supprimer,
    "signalerCommentaire" => $signalerCommentaire,
    "supprimerAdmin"   => $supprimerAdmin,
    "signalements"     => $signalements,
    "supprimerSignale" => $supprimerSignale,
];

if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}