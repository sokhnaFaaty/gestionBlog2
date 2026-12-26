<?php
require_once(ROOT . "/db/database.php");

// Enregistre un message de contact
function addContact(array $data): bool {
    $sql = "INSERT INTO contact (nom, email, sujet, message)
            VALUES (:nom, :email, :sujet, :message)";
    executeUpdate($sql, [
        ':nom'     => $data['nom'],
        ':email'   => $data['email'],
        ':sujet'   => $data['sujet'],
        ':message' => $data['message'],
    ]);

    require_once(ROOT . "/models/notificationModel.php");
    notifierAdmins(
        "contact",
        "Nouveau message de contact : « " . ($data['sujet'] ?? 'Sans sujet') . " »",
        path("utilisateur", "messages")
    );
    return true;
}

// Messages reçus (admin)
function findContactsPagines(int $page = 1, int $parPage = 6): array {
    return executeSelect(
        "SELECT * FROM contact ORDER BY date_envoi DESC LIMIT :limit OFFSET :offset",
        ["limit" => $parPage, "offset" => ($page - 1) * $parPage]
    );
}

// ── Statistiques pour la page "À propos"

function statArticlesPublies(): int {
    $r = executeSelect("SELECT COUNT(*) AS total FROM article WHERE statut = 'Publie'", [], true);
    return (int)$r["total"];
}

function statAuteurs(): int {
    $r = executeSelect("SELECT COUNT(*) AS total FROM utilisateur WHERE role = 'auteur'", [], true);
    return (int)$r["total"];
}
