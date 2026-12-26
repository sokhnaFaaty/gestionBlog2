<?php
// Change le mot de passe d'un compte, depuis le serveur :
//
//   php bin/mot-de-passe.php
//
// Le mot de passe n'est ni affiché, ni gardé dans l'historique des commandes.

if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('ROOT', dirname(__DIR__) . '/');
require ROOT . 'config/securite.php';
require ROOT . (is_file(ROOT . 'env.php') ? 'env.php' : 'env.dev.php');
require ROOT . 'models/authModel.php';

$demander = static function (string $question, bool $cache = false): string {
    echo $question;
    $masquer = $cache && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($masquer) shell_exec('stty -echo');
    $reponse = rtrim((string)fgets(STDIN), "\r\n");
    if ($masquer) shell_exec('stty echo');
    if ($cache) echo "\n";
    return $reponse;
};
$arreter = static function (string $message): never {
    fwrite(STDERR, $message . "\n");
    exit(1);
};

$compte = login($demander('Email du compte : '));
if (!$compte) $arreter("Aucun compte avec cet email.");

$nouveau = $demander('Nouveau mot de passe (8 caractères minimum) : ', true);
if (mb_strlen($nouveau) < 8 || mb_strlen($nouveau) > 72) $arreter("Il faut entre 8 et 72 caractères. Rien n'a changé.");
if ($demander('Encore une fois : ', true) !== $nouveau) $arreter("Les deux saisies sont différentes. Rien n'a changé.");

executeUpdate('UPDATE utilisateur SET mdp = :mdp WHERE id_utilisateur = :id', [
    'mdp' => password_hash($nouveau, PASSWORD_DEFAULT),
    'id'  => $compte['id_utilisateur'],
]);
echo "Mot de passe changé pour {$compte['prenom']} {$compte['nom']}. Ses sessions ouvertes sont fermées.\n";
