<?php
require_once(ROOT . "/db/database.php");

function login(string $email) {
    return executeSelect(
        "SELECT * FROM utilisateur WHERE LOWER(email) = LOWER(:email)",
        ["email" => trim($email)],
        true
    );
}

function findCompteById(int $id): array|false {
    return executeSelect("SELECT * FROM utilisateur WHERE id_utilisateur = :id", ["id" => $id], true);
}

function emailExists(string $email): bool {
    return login($email) !== false;
}

// ── SESSION ──

// Change dès que le mot de passe change : les autres appareils sont alors déconnectés.
function empreinteCompte(array $compte): string {
    return hash('sha256', $compte["id_utilisateur"] . '|' . $compte["mdp"]);
}

// Ce qu'on garde en session : jamais le mot de passe.
function compteEnSession(array $compte): array {
    return [
        "id_utilisateur" => (int)$compte["id_utilisateur"],
        "nom"            => $compte["nom"],
        "prenom"         => $compte["prenom"],
        "email"          => $compte["email"],
        "role"           => $compte["role"],
        "empreinte"      => empreinteCompte($compte),
    ];
}

// Vérifie les identifiants et ouvre la session. Renvoie les erreurs (tableau vide = connecté).
function connecterCompte(string $email, string $motDePasse): array {
    $ip        = $_SERVER["REMOTE_ADDR"] ?? "";
    $cleCompte = "connexion|" . mb_strtolower(trim($email)) . "|" . $ip;
    $cleIp     = "connexion-ip|" . $ip;

    if (limiteAtteinte($cleCompte, 5) || limiteAtteinte($cleIp, 50)) {
        return ["connect" => "Trop de tentatives. Patientez 15 minutes avant de réessayer."];
    }

    $compte = login($email);
    if (!$compte) {
        // Même durée de réponse, que le compte existe ou non.
        password_hash($motDePasse, PASSWORD_DEFAULT);
    }
    if (!$compte || !motDePasseValide($motDePasse, $compte["mdp"])) {
        compterEssai($cleCompte);
        compterEssai($cleIp);
        return ["connect" => "Email ou mot de passe incorrect."];
    }
    if (!empty($compte["banni"])) {
        return ["banned" => "Votre compte a été suspendu par un administrateur."];
    }
    oublierEssais($cleCompte);

    // Migration : hache le mot de passe des anciens comptes encore en clair.
    $nouveauHash = rehashMotDePasseSiNecessaire($motDePasse, $compte["mdp"]);
    if ($nouveauHash !== null) {
        executeUpdate("UPDATE utilisateur SET mdp = :mdp WHERE id_utilisateur = :id", [
            "mdp" => $nouveauHash,
            "id"  => (int)$compte["id_utilisateur"],
        ]);
        $compte["mdp"] = $nouveauHash;
    }

    // Anti-fixation de session : nouvel identifiant et nouveau jeton à chaque connexion.
    session_regenerate_id(true);
    unset($_SESSION["csrf_token"]);
    $_SESSION["user"] = compteEnSession($compte);
    return [];
}

function deconnecterCompte(): void {
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires"  => 1,
        "path"     => $cookie["path"],
        "secure"   => $cookie["secure"],
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_destroy();
}

// Règles communes à toutes les créations de compte.
const REGLES_COMPTE = [
    "nom"      => "required|string|max:100",
    "prenom"   => "required|string|max:100",
    "email"    => "required|email|max:150|unique",
    "password" => "required|min:8|max:72",
];

function registerUser(array $data): bool {
    //seuls auteur et lecteur peuvent s'inscrire
    $rolesAutorises = ["auteur", "lecteur"];
    if (!in_array($data["role"], $rolesAutorises)) {
        return false;
    }

    $sql = "INSERT INTO utilisateur (nom, prenom, email, mdp, role)
            VALUES (:nom, :prenom, :email, :mdp, :role)";
    executeUpdate($sql, [
        "nom"    => trim($data["nom"]),
        "prenom" => trim($data["prenom"]),
        "email"  => trim($data["email"]),
        "mdp"    => password_hash($data["mdp"], PASSWORD_DEFAULT),
        "role"   => $data["role"],
    ]);
    return true;
}

// ── MOTS DE PASSE ──

// Compare en acceptant les anciens mots de passe stockés en clair
// pour permettre une migration sans casser les comptes existants.
function motDePasseValide(string $saisi, string $stocke): bool {
    if (str_starts_with($stocke, '$2')) {
        return password_verify($saisi, $stocke);
    }
    return hash_equals($stocke, $saisi);
}

// Retourne un nouveau hash à enregistrer si la migration est nécessaire, sinon null.
function rehashMotDePasseSiNecessaire(string $saisi, string $stocke): ?string {
    if (str_starts_with($stocke, '$2')) {
        return password_needs_rehash($stocke, PASSWORD_DEFAULT)
            ? password_hash($saisi, PASSWORD_DEFAULT)
            : null;
    }
    // Ancien mot de passe en clair : on le hache.
    return $stocke === $saisi ? password_hash($saisi, PASSWORD_DEFAULT) : null;
}