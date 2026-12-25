<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function utilisateurConnecte($pdo) {
    if (empty($_SESSION['utilisateur_id'])) {
        return null;
    }
    // On relit le rôle en base à chaque page :
    // si l'admin change un rôle, il s'applique sans reconnexion.
    $stmt = $pdo->prepare("SELECT id, nom, email, role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['utilisateur_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        return null;
    }
    $_SESSION['role'] = $user['role'];
    $_SESSION['nom'] = $user['nom'];
    return $user;
}

function exigerAdmin($pdo) {
    $user = utilisateurConnecte($pdo);
    if (!$user) {
        header('Location: ../auth/login.php');
        exit;
    }
    if ($user['role'] !== 'admin') {
        header('Location: ../index.php?erreur=acces_refuse');
        exit;
    }
    return $user;
}