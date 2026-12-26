<?php
require_once(ROOT . "/db/database.php");

// ── LECTURE 

// Auteurs proposés dans le filtre public : ceux qui ont au moins un article visible
function findAuteursPublies(): array {
    return executeSelect(
        "SELECT u.id_utilisateur, u.nom, u.prenom
         FROM utilisateur u
         WHERE (u.banni IS NULL OR u.banni = false)
           AND EXISTS (SELECT 1 FROM article a WHERE a.id_utilisateur = u.id_utilisateur AND a.statut = 'Publie')
         ORDER BY u.nom ASC, u.prenom ASC"
    );
}

// ── COMPTAGE 

function countUtilisateursByRole(string $role): int {
    $sql    = "SELECT COUNT(*) as total FROM utilisateur WHERE role = :role";
    $result = executeSelect($sql, ["role" => $role], true);
    return (int)$result["total"];
}

// ── CRÉATION / MODIFICATION / SUPPRESSION ──

function addAdmin(array $data): void {
    $sql = "INSERT INTO utilisateur (nom, prenom, email, mdp, role)
            VALUES (:nom, :prenom, :email, :mdp, 'admin')";
    executeUpdate($sql, [
        "nom"    => trim($data["nom"]),
        "prenom" => trim($data["prenom"]),
        "email"  => trim($data["email"]),
        "mdp"    => password_hash($data["password"], PASSWORD_DEFAULT),
    ]);
}

// Renvoie faux si l'admin a des articles : les supprimer avec lui serait une perte.
function deleteAdmin(int $id): bool {
    return executeUpdate(
        "DELETE FROM utilisateur
         WHERE id_utilisateur = :id AND role = 'admin'
           AND NOT EXISTS (SELECT 1 FROM article WHERE id_utilisateur = :id2)",
        ["id" => $id, "id2" => $id]
    ) > 0;
}

function toggleBanAuteur(int $id): void {
    $auteur = executeSelect(
        "SELECT nom, prenom, banni FROM utilisateur WHERE id_utilisateur = :id AND role = 'auteur'",
        ["id" => $id],
        true
    );

    if (!$auteur) return;

    $sql = "UPDATE utilisateur SET banni = NOT COALESCE(banni, false) WHERE id_utilisateur = :id";
    executeUpdate($sql, ["id" => $id]);

    require_once(ROOT . "/models/notificationModel.php");
    $nom   = trim(($auteur["prenom"] ?? "") . " " . ($auteur["nom"] ?? ""));
    $banni = !$auteur["banni"]; // désormais banni si ce n'était pas le cas
    notifierAdmins(
        "utilisateur",
        ($banni ? "Auteur banni" : "Auteur réhabilité") . " : " . $nom,
        path("utilisateur", "listeAuteurs")
    );
}

// ── PAGINATION 

// Auteurs paginés
function findAllAuteursPagines(int $page = 1, int $parPage = 6): array {
    $offset = ($page - 1) * $parPage;
    $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.role, u.banni,
            (SELECT COUNT(*) FROM article WHERE id_utilisateur = u.id_utilisateur) as nb_articles
            FROM utilisateur u
            WHERE u.role = 'auteur'
            ORDER BY u.nom ASC
            LIMIT :limit OFFSET :offset";
    return executeSelect($sql, ["limit" => $parPage, "offset" => $offset]);
}

function countAllAuteurs(): int {
    $sql    = "SELECT COUNT(*) as total FROM utilisateur WHERE role = 'auteur'";
    $result = executeSelect($sql, [], true);
    return (int)$result["total"];
}

// Admins paginés
function findAllAdminsPagines(int $page = 1, int $parPage = 6): array {
    $offset = ($page - 1) * $parPage;
    $sql = "SELECT id_utilisateur, nom, prenom, email, role, banni FROM utilisateur
            WHERE role = 'admin'
            ORDER BY nom ASC
            LIMIT :limit OFFSET :offset";
    return executeSelect($sql, ["limit" => $parPage, "offset" => $offset]);
}

function countAllAdmins(): int {
    $sql    = "SELECT COUNT(*) as total FROM utilisateur WHERE role = 'admin'";
    $result = executeSelect($sql, [], true);
    return (int)$result["total"];
}