<?php
require_once ROOT . "/models/utilisateurModel.php";

$action = $_REQUEST["action"] ?? "index";

// Toutes les actions utilisateur nécessitent d'être connecté
auth();

// ── ACTIONS ADMIN 

$listeAuteurs = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $page     = numeroPage();
    $parPage  = 6;
    $total    = countAllAuteurs();
    $auteurs  = findAllAuteursPagines($page, $parPage);
    loadView("utilisateurs/listeAuteurs", [
        "auteurs"    => $auteurs,
        "page"       => $page,
        "totalPages" => ceil($total / $parPage),
    ], "side");
};

$banirAuteur = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $id = (int)($_POST["id_utilisateur"] ?? 0);
    toggleBanAuteur($id);
    redirectTo("utilisateur", "listeAuteurs");
};

$listeAdmins = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $page     = numeroPage();
    $parPage  = 6;
    $total    = countAllAdmins();
    $admins   = findAllAdminsPagines($page, $parPage);
    loadView("utilisateurs/listeAdmins", [
        "admins"     => $admins,
        "page"       => $page,
        "totalPages" => ceil($total / $parPage),
    ], "side");
};

$addAdmin = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    $errors = [];

    if (isset($_POST["btn_ajouter_admin"])) {
        require_once ROOT . "/models/authModel.php";
        $errors = validations($_POST, REGLES_COMPTE, "emailExists");

        if (validate($errors)) {
            addAdmin($_POST);
            flash("Administrateur ajouté.");
            redirectTo("utilisateur", "listeAdmins");
        }
    }

    loadView("utilisateurs/addAdmin", ["errors" => $errors], "side");
};

$supprimerAdmin = function () {
    if (!hasRole("admin")) redirectTo("article", "home");

    $id         = (int)($_POST["id_utilisateur"] ?? 0);
    $idConnecte = (int)($_SESSION["user"]["id_utilisateur"] ?? 0);

    if ($id && $id !== $idConnecte) {
        if (deleteAdmin($id)) {
            flash("Administrateur supprimé.");
        } else {
            flash("Ce compte a encore des articles : il faut les supprimer avant.", false);
        }
    }
    redirectTo("utilisateur", "listeAdmins");
};

$listeNewsletters = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    require_once ROOT . "/models/newsletterModel.php";
    $page        = numeroPage();
    $parPage     = 6;
    $total       = countAllNewsletters();
    $newsletters = findNewslettersEmailsPagines($page, $parPage);
    loadView("utilisateurs/listeNewsletter", [
        "newsletters" => $newsletters,
        "page"        => $page,
        "parPage"     => $parPage,
        "total"       => $total,
        "totalPages"  => ceil($total / $parPage),
    ], "side");
};

// Messages envoyés par la page Contact
$messages = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    require_once ROOT . "/models/contactModel.php";
    $page    = numeroPage();
    $parPage = 6;
    $total   = countTable("contact");
    loadView("utilisateurs/messages", [
        "messages"   => findContactsPagines($page, $parPage),
        "page"       => $page,
        "total"      => $total,
        "totalPages" => (int)ceil($total / $parPage),
    ], "side");
};

$dashboard = function () {
    if (!hasRole("admin")) redirectTo("article", "home");
    require_once ROOT . "/models/articleModel.php";

    $stats = [
        "total_articles"      => countTable("article"),
        "total_auteurs"       => countUtilisateursByRole("auteur"),
        "total_lecteurs"      => countUtilisateursByRole("lecteur"),
        "total_admins"        => countUtilisateursByRole("admin"),
        "articles_en_attente" => countArticlesByStatut("En attente"),
        "articles_publies"    => countArticlesByStatut("Publie"),
        "articles_rejetes"    => countArticlesByStatut("Rejete"),
        "total_commentaires"  => countTable("commentaire"),
        "derniers_articles"   => findDerniersArticles(),
    ];
    loadView("utilisateurs/dashboard", $stats, "side");
};
// ── ROUTING

$actions = [
    "index"          => $dashboard,
    "dashboard"      => $dashboard,
    "listeAuteurs"   => $listeAuteurs,
    "banirAuteur"    => $banirAuteur,
    "listeAdmins"    => $listeAdmins,
    "addAdmin"       => $addAdmin,
    "supprimerAdmin" => $supprimerAdmin,
    "listeNewsletters" => $listeNewsletters,
    "messages"       => $messages,
];

if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}