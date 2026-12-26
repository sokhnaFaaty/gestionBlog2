<?php

// Une seule connexion par page : on la garde ouverte entre deux requêtes SQL.
function openConnexion(): PDO {
    static $con = null;
    if ($con === null) {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $con = new PDO($dsn, DB_USERNAME, DB_PASSWORD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            error_log('Erreur de connexion BDD : ' . $e->getMessage());
            throw new BaseIndisponible('Connexion impossible à la base de données.');
        }
    }
    return $con;
}

function executeSelect(string $sql, array $data = [], $one = false) {
    $statement = openConnexion()->prepare($sql);
    $statement->execute($data);
    return $one ? $statement->fetch() : $statement->fetchAll();
}

// Renvoie le nombre de lignes touchées.
function executeUpdate(string $sql, array $data): int {
    $statement = openConnexion()->prepare($sql);
    $statement->execute($data);
    return $statement->rowCount();
}

// Tout réussit ou rien n'est enregistré.
function transaction(callable $operations): mixed {
    $con = openConnexion();
    $con->beginTransaction();
    try {
        $resultat = $operations();
        $con->commit();
        return $resultat;
    } catch (\Throwable $e) {
        $con->rollBack();
        throw $e;
    }
}
