<?php
// Copier ce fichier vers db.php puis adapter les valeurs.
// db.php est ignoré par Git : ne jamais le pousser sur GitHub.
$host = 'localhost';
$dbname = 'expensecloud';
$user = 'root';
$password = '';   // XAMPP : vide par défaut

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
