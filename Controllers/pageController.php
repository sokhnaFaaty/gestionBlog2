<?php
require_once ROOT . "/models/contactModel.php";
require_once ROOT . "/config/seo.php";

// ── PAGE À PROPOS (publique)

$apropos = function () {
    $stats = [
        "articles"     => statArticlesPublies(),
        "auteurs"      => statAuteurs(),
        "categories"   => countTable("categorie"),
        "commentaires" => countTable("commentaire"),
    ];
    loadView("pages/apropos", [
        "stats" => $stats,
        "seo"   => seoPage("page/apropos", "À propos : le blog où chacun peut écrire", "Plume & Clic est un blog participatif né au Sénégal : les auteurs publient, l'équipe relit chaque article et les lecteurs commentent.", "AboutPage"),
    ], "base");
};

// ── PAGE CONTACT (publique)

$contact = function () {
    $errors = [];

    if (isset($_POST["btn_contact"])) {
        $rules = [
            "nom"     => "required|max:150",
            "email"   => "required|email|max:150",
            "sujet"   => "required|max:200",
            "message" => "required|max:5000",
        ];
        $errors = validations($_POST, $rules);

        if (validate($errors) && !envoiAutorise("contact")) {
            $errors["message"] = "Trop de messages envoyés. Réessayez dans une heure.";
        }

        if (validate($errors)) {
            addContact([
                "nom"     => trim($_POST["nom"]),
                "email"   => trim($_POST["email"]),
                "sujet"   => trim($_POST["sujet"]),
                "message" => trim($_POST["message"]),
            ]);
            // PRG : message flash + redirection pour éviter le renvoi au rechargement
            $_SESSION["flash_success"] = "Votre message a bien été envoyé. Merci !";
            redirectTo("page", "contact");
        }
    }

    // Récupère puis efface le message flash (affiché une seule fois)
    $success = $_SESSION["flash_success"] ?? null;
    unset($_SESSION["flash_success"]);

    loadView("pages/contact", [
        "errors"  => $errors,
        "success" => $success,
        "seo"     => seoPage("page/contact", "Nous contacter", "Une question, une idée d'article ou un partenariat ? Écrivez à l'équipe de Plume & Clic, le blog participatif sénégalais.", "ContactPage"),
    ], "base");
};

// ── ROUTING

$actions = [
    "index"   => $apropos,
    "apropos" => $apropos,
    "contact" => $contact,
];

$action = $_REQUEST["action"] ?? "apropos";
if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}
