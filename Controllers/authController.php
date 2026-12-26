<?php
require_once ROOT . "/models/authModel.php";

// Chacun arrive dans son espace selon son rôle
$ouvrirEspace = function () {
    if (hasRole("admin"))  redirectTo("utilisateur", "dashboard");
    if (hasRole("auteur")) redirectTo("article", "liste");
    redirectTo("article", "home");
};

// En POST seulement : sinon une simple image piégée sur un autre site déconnecterait le visiteur
$logout = function () {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") redirectTo("article", "home");
    deconnecterCompte();
    redirectTo("auth", "login");
};

$login = function () use ($ouvrirEspace) {
    // Redirection intelligente si déjà connecté (Seul l'admin accède au dashboard)
    if (isConnected()) $ouvrirEspace();
    
    $errors = [];
    if (isset($_POST["connect"])) {
        $rules = [
            "email"    => "required",
            "password" => "required",
        ];
        $errors = validations($_POST, $rules);

        if (validate($errors)) {
            $errors = connecterCompte($_POST["email"], $_POST["password"]);
            if (validate($errors)) $ouvrirEspace();
        }
    }
    loadView("auth/login", ["errors" => $errors, "seo" => ["titre" => "Connexion"]], "auth");
};

$register = function () use ($ouvrirEspace) {
    if (isConnected()) $ouvrirEspace();
    
    $errors = [];
    if (isset($_POST["register_btn"])) {
        $rules = [
            "role" => "required",
        ] + REGLES_COMPTE;
        
        $errors = validations($_POST, $rules, 'emailExists');

        // Vérification de la confirmation du mot de passe
        if (empty($errors["password"])) {
            if (trim($_POST["password_confirmation"] ?? "") === "") {
                $errors["password_confirmation"] = "Veuillez confirmer le mot de passe.";
            } elseif ($_POST["password"] !== $_POST["password_confirmation"]) {
                $errors["password_confirmation"] = "Les mots de passe ne correspondent pas.";
            }
        }

        if (validate($errors) && !envoiAutorise("inscription")) {
            $errors["global"] = "Trop d'inscriptions depuis cette connexion. Réessayez dans une heure.";
        }

        if (validate($errors)) {
            $data = [
                "nom"    => $_POST["nom"],
                "prenom" => $_POST["prenom"],
                "email"  => $_POST["email"],
                "mdp"    => $_POST["password"],
                "role"   => $_POST["role"]
            ];
            
            if (registerUser($data)) {
                flash("Compte créé. Connectez-vous pour commencer.");
                redirectTo("auth", "login");
            } else {
                $errors["global"] = "Une erreur est survenue lors de l'inscription";
            }
        }
    }
    loadView("auth/register", ["errors" => $errors, "seo" => ["titre" => "Inscription"]], "auth");
};

$actions = [
    "login"    => $login,
    "logout"   => $logout,
    "register" => $register,
];

$action = $_REQUEST["action"] ?? "login";

if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}
