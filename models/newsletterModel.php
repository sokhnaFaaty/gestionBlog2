<?php
require_once(ROOT . "/db/database.php");
function inscrireNewsletter(string $email): void {
    // Déjà abonné : rien à faire, et on ne le révèle pas.
    $deja = executeSelect("SELECT 1 FROM newsletter WHERE LOWER(email) = LOWER(:email)", ["email" => $email], true);
    if ($deja || !executeUpdate("INSERT INTO newsletter (email) VALUES (:email) ON CONFLICT DO NOTHING", ["email" => $email])) {
        return;
    }

    require_once(ROOT . "/models/notificationModel.php");
    notifierAdmins(
        "newsletter",
        "Nouvel abonné à la newsletter : " . $email,
        path("utilisateur", "listeNewsletters")
    );
}

function findAllNewslettersEmails(){
 $sql = "SELECT email, date_inscription FROM newsletter ORDER BY date_inscription DESC";
    
    return executeSelect($sql);
}

function findNewslettersEmailsPagines(int $page = 1, int $parPage = 6): array {
    $offset = ($page - 1) * $parPage;
    $sql = "SELECT email, date_inscription FROM newsletter
            ORDER BY date_inscription DESC
            LIMIT :limit OFFSET :offset";
    return executeSelect($sql, ["limit" => $parPage, "offset" => $offset]);
}

function countAllNewsletters(): int {
    $result = executeSelect("SELECT COUNT(*) as total FROM newsletter", [], true);
    return (int)($result["total"] ?? 0);
}