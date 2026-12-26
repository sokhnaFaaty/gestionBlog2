<?php
require_once ROOT . "/models/newsletterModel.php";

$subscribe = function () {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        flash("Cette adresse email n'est pas valide.", false);
    } elseif (!envoiAutorise("newsletter")) {
        flash("Trop d'envois. Réessayez dans une heure.", false);
    } else {
        inscrireNewsletter($email);
        flash("C'est noté : vous êtes inscrit à la newsletter.");
    }

    redirectTo("article", "home");
};

$actions = [
    'subscribe' => $subscribe,
];

$action = $_REQUEST['action'] ?? '';
if (array_key_exists($action, $actions)) {
    $actions[$action]();
} else {
    notFound();
}
