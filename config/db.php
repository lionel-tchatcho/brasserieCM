<?php
/**
 * Connexion à la base de données BRASSERIE (PDO / MySQL)
 * À adapter selon ton environnement (hôte, utilisateur, mot de passe).
 */

$DB_HOTE   = 'localhost';
$DB_NOM    = 'brasserie';
$DB_USER   = 'root';
$DB_PASS   = '';
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host={$DB_HOTE};dbname={$DB_NOM};charset={$DB_CHARSET}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // En production : journaliser l'erreur plutôt que l'afficher
    die('Connexion à la base de données impossible : ' . $e->getMessage());
}
